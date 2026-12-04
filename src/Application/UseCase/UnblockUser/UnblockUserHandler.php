<?php

namespace UserManagement\Application\UseCase\UnblockUser;

use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\UserNotFound;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Desbloquea una cuenta bloqueada por intentos fallidos.
 */
final readonly class UnblockUserHandler
{
    public function __construct(
        private UserRepository $users,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private TransactionManager $transaction,
    ) {}

    public function __invoke(UnblockUserCommand $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $user = $this->users->lockById($command->userId) ?? throw new UserNotFound;
            $this->policy->ensureCanManage($command->actor, $user);

            $before = $user->status()->value;
            $user->unblock();
            $this->users->save($user);

            $this->audit->log(
                $command->actor->userId,
                AuditAction::USER_UNBLOCKED,
                'user',
                $user->id(),
                AuditChanges::diff(['status' => $before], ['status' => $user->status()->value]),
                $command->client,
            );
        });
    }
}
