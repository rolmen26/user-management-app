<?php

namespace UserManagement\Application\UseCase\ResetPassword;

use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Exception\InvalidPasswordResetToken;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Interfaces\TokenGenerator;
use UserManagement\Domain\Repository\PasswordResetTokenRepository;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\ValueObject\Password;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Restablece la contraseña con un token válido y cierra las sesiones.
 */
final readonly class ResetPasswordHandler
{
    public function __construct(
        private PasswordResetTokenRepository $resetTokens,
        private UserRepository $users,
        private SessionRepository $sessions,
        private TokenGenerator $tokens,
        private PasswordHasher $hasher,
        private AuthEventRecorder $authEvents,
        private TransactionManager $transaction,
        private Clock $clock,
    ) {}

    /**
     * @throws InvalidPasswordResetToken
     */
    public function __invoke(ResetPasswordCommand $command): void
    {
        $password = Password::fromString($command->password);
        $now = $this->clock->now();

        $userId = $this->transaction->run(function () use ($command, $password, $now): int {
            $token = $this->resetTokens->lockByHash($this->tokens->hash($command->token));

            if ($token === null || ! $token->isUsableAt($now)) {
                throw new InvalidPasswordResetToken;
            }

            $user = $this->users->lockById($token->userId()) ?? throw new InvalidPasswordResetToken;

            $user->changePassword($this->hasher->hash($password->value));
            $this->users->save($user);

            $token->consume($now);
            $this->resetTokens->save($token);

            $this->sessions->endAllForUser((int) $user->id(), SessionEndReason::PASSWORD_RESET, $now);

            return (int) $user->id();
        });

        $this->authEvents->record(AuthEventType::PASSWORD_RESET_COMPLETED, $userId, null, true, $command->client);
    }
}
