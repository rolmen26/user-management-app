<?php

namespace UserManagement\Application\UseCase\DeletePerson;

use UserManagement\Application\Service\PersonWriter;
use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\PersonHasActiveAccount;
use UserManagement\Domain\Exception\PersonNotFound;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Elimina lógicamente una persona sin cuenta vigente.
 */
final readonly class DeletePersonHandler
{
    public function __construct(
        private PersonRepository $persons,
        private UserRepository $users,
        private PersonWriter $personWriter,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private TransactionManager $transaction,
    ) {}

    public function __invoke(DeletePersonCommand $command): void
    {
        $this->policy->ensureIsAdmin($command->actor);

        $this->transaction->run(function () use ($command): void {
            $person = $this->persons->lockById($command->personId) ?? throw new PersonNotFound;

            if ($this->users->findByPersonId((int) $person->id()) !== null) {
                throw new PersonHasActiveAccount;
            }

            $this->persons->delete((int) $person->id());

            $this->audit->log(
                $command->actor->userId,
                AuditAction::PERSON_DELETED,
                'person',
                $person->id(),
                AuditChanges::of($this->personWriter->snapshot($person)),
                $command->client,
            );
        });
    }
}
