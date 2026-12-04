<?php

namespace UserManagement\Application\UseCase\DeleteUser;

use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\UserNotFound;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Elimina lógicamente un usuario común y cierra sus sesiones.
 */
final readonly class DeleteUserHandler
{
    public function __construct(
        private UserRepository $users,
        private SessionRepository $sessions,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private TransactionManager $transaction,
        private Clock $clock,
    ) {}

    public function __invoke(DeleteUserCommand $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $user = $this->users->lockById($command->userId) ?? throw new UserNotFound;
            $this->policy->ensureCanManage($command->actor, $user);

            $this->sessions->endAllForUser((int) $user->id(), SessionEndReason::REVOKED, $this->clock->now());
            $this->users->delete((int) $user->id());

            $this->audit->log(
                $command->actor->userId,
                AuditAction::USER_DELETED,
                'user',
                $user->id(),
                AuditChanges::of(['username' => $user->username()->value]),
                $command->client,
            );
        });
    }
}
