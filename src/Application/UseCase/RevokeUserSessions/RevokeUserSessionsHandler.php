<?php

namespace UserManagement\Application\UseCase\RevokeUserSessions;

use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Exception\UserNotFound;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Cierra las sesiones abiertas de un usuario común.
 */
final readonly class RevokeUserSessionsHandler
{
    public function __construct(
        private UserRepository $users,
        private SessionRepository $sessions,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private AuthEventRecorder $authEvents,
        private TransactionManager $transaction,
        private Clock $clock,
    ) {}

    /**
     * @return int Cantidad de sesiones revocadas.
     */
    public function __invoke(RevokeUserSessionsCommand $command): int
    {
        return $this->transaction->run(function () use ($command): int {
            $user = $this->users->lockById($command->userId) ?? throw new UserNotFound;
            $this->policy->ensureCanManage($command->actor, $user);

            $revoked = $this->sessions->endAllForUser((int) $user->id(), SessionEndReason::REVOKED, $this->clock->now());

            if ($revoked > 0) {
                $this->authEvents->record(AuthEventType::SESSION_REVOKED, $user->id(), null, true, $command->client);
            }

            $this->audit->log(
                $command->actor->userId,
                AuditAction::USER_SESSIONS_REVOKED,
                'user',
                $user->id(),
                AuditChanges::of(['revoked_sessions' => $revoked]),
                $command->client,
            );

            return $revoked;
        });
    }
}
