<?php

namespace UserManagement\Application\UseCase\Login;

use DateTimeImmutable;
use UserManagement\Application\Config\SecuritySettings;
use UserManagement\Application\DTO\AuthenticatedSession;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Exception\AccountInactive;
use UserManagement\Domain\Exception\AccountLocked;
use UserManagement\Domain\Exception\ActiveSessionExists;
use UserManagement\Domain\Exception\InvalidCredentials;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Interfaces\TokenGenerator;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\Session\UserSession;
use UserManagement\Domain\User\User;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Shared\Domain\Exception\DomainError;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Inicia sesión por correo o usuario, con bloqueo por intentos y sesión única.
 */
final readonly class LoginHandler
{
    public function __construct(
        private UserRepository $users,
        private SessionRepository $sessions,
        private PasswordHasher $hasher,
        private TokenGenerator $tokens,
        private AuthEventRecorder $authEvents,
        private TransactionManager $transaction,
        private Clock $clock,
        private SecuritySettings $settings,
    ) {}

    /**
     * @throws DomainError
     */
    public function __invoke(LoginCommand $command): AuthenticatedSession
    {
        $now = $this->clock->now();

        $outcome = $this->transaction->run(fn (): AuthenticatedSession|DomainError => $this->attempt($command, $now));

        if ($outcome instanceof DomainError) {
            throw $outcome;
        }

        return $outcome;
    }

    private function attempt(LoginCommand $command, DateTimeImmutable $now): AuthenticatedSession|DomainError
    {
        $user = $this->users->lockByLogin($command->identifier);

        if ($user === null) {
            $this->hasher->verifyAgainstDummy($command->password);
            $this->record(AuthEventType::LOGIN_FAILED, null, $command, false);

            return new InvalidCredentials;
        }

        $passwordMatches = $this->hasher->verify($command->password, $user->passwordHash());

        if ($user->status() !== UserStatus::ACTIVE) {
            return $this->rejectUnavailableAccount($user, $passwordMatches, $command);
        }

        if (! $passwordMatches) {
            return $this->registerFailure($user, $command);
        }

        $rejection = $this->ensureNoActiveSession($user, $command, $now);

        if ($rejection !== null) {
            return $rejection;
        }

        return $this->openSession($user, $command, $now);
    }

    private function rejectUnavailableAccount(User $user, bool $passwordMatches, LoginCommand $command): DomainError
    {
        if (! $passwordMatches) {
            $this->record(AuthEventType::LOGIN_FAILED, $user->id(), $command, false);

            return new InvalidCredentials;
        }

        if ($user->status() === UserStatus::BLOCKED) {
            $this->record(AuthEventType::LOGIN_REJECTED_BLOCKED, $user->id(), $command, false);

            return new AccountLocked;
        }

        $this->record(AuthEventType::LOGIN_REJECTED_INACTIVE, $user->id(), $command, false);

        return new AccountInactive;
    }

    private function registerFailure(User $user, LoginCommand $command): DomainError
    {
        $justLocked = $user->registerFailedLogin($this->settings->maxFailedAttempts);
        $this->users->save($user);

        $this->record(AuthEventType::LOGIN_FAILED, $user->id(), $command, false);

        if ($justLocked) {
            $this->record(AuthEventType::ACCOUNT_LOCKED, $user->id(), $command, true);
        }

        return new InvalidCredentials;
    }

    private function ensureNoActiveSession(User $user, LoginCommand $command, DateTimeImmutable $now): ?DomainError
    {
        $openSession = $this->sessions->findOpenForUser((int) $user->id());

        if ($openSession === null) {
            return null;
        }

        if (! $openSession->isExpiredAt($now)) {
            $this->record(AuthEventType::LOGIN_REJECTED_ACTIVE_SESSION, $user->id(), $command, false);

            return new ActiveSessionExists;
        }

        $openSession->end(SessionEndReason::EXPIRED, $now);
        $this->sessions->save($openSession);
        $this->record(AuthEventType::SESSION_EXPIRED, $user->id(), $command, true);

        return null;
    }

    private function openSession(User $user, LoginCommand $command, DateTimeImmutable $now): AuthenticatedSession
    {
        $plainToken = $this->tokens->generate();

        $session = $this->sessions->save(UserSession::start(
            userId: (int) $user->id(),
            tokenHash: $this->tokens->hash($plainToken),
            client: $command->client,
            lifetime: $this->settings->sessionLifetime,
            now: $now,
        ));

        $user->registerSuccessfulLogin($now);
        $this->users->save($user);

        $this->record(AuthEventType::LOGIN_SUCCESS, $user->id(), $command, true);

        return new AuthenticatedSession($plainToken, $session->expiresAt(), (int) $user->id());
    }

    private function record(AuthEventType $type, ?int $userId, LoginCommand $command, bool $successful): void
    {
        $this->authEvents->record($type, $userId, $command->identifier, $successful, $command->client);
    }
}
