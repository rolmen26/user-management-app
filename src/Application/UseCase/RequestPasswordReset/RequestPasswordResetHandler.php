<?php

namespace UserManagement\Application\UseCase\RequestPasswordReset;

use UserManagement\Application\Config\SecuritySettings;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Interfaces\PasswordResetNotifier;
use UserManagement\Domain\Interfaces\TokenGenerator;
use UserManagement\Domain\PasswordReset\PasswordResetToken;
use UserManagement\Domain\Repository\PasswordResetTokenRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\User\User;
use UserManagement\Domain\ValueObject\EmailAddress;
use UserManagement\Shared\Domain\Exception\ValidationError;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Genera un token de recuperación y lo envía por correo.
 */
final readonly class RequestPasswordResetHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordResetTokenRepository $resetTokens,
        private TokenGenerator $tokens,
        private PasswordResetNotifier $notifier,
        private AuthEventRecorder $authEvents,
        private TransactionManager $transaction,
        private Clock $clock,
        private SecuritySettings $settings,
    ) {}

    public function __invoke(RequestPasswordResetCommand $command): void
    {
        $user = $this->findUser($command->email);

        if ($user === null) {
            $this->authEvents->record(AuthEventType::PASSWORD_RESET_REQUESTED, null, $command->email, false, $command->client);

            return;
        }

        $now = $this->clock->now();
        $plainToken = $this->tokens->generate();
        $ttl = $this->settings->passwordResetTtlMinutes;

        $this->transaction->run(function () use ($user, $plainToken, $ttl, $now): void {
            $this->resetTokens->invalidatePendingForUser((int) $user->id(), $now);
            $this->resetTokens->save(PasswordResetToken::issue((int) $user->id(), $this->tokens->hash($plainToken), $ttl, $now));
        });

        $this->notifier->send($user->email(), $plainToken, $ttl);
        $this->authEvents->record(AuthEventType::PASSWORD_RESET_REQUESTED, $user->id(), $command->email, true, $command->client);
    }

    private function findUser(string $email): ?User
    {
        try {
            return $this->users->findByEmail(EmailAddress::fromString($email));
        } catch (ValidationError) {
            return null;
        }
    }
}
