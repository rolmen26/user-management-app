<?php

namespace UserManagement\Application\UseCase\UpdatePerson;

use UserManagement\Application\Service\PersonWriter;
use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\PersonNotFound;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Edita los datos de una persona.
 */
final readonly class UpdatePersonHandler
{
    public function __construct(
        private PersonRepository $persons,
        private UserRepository $users,
        private PersonWriter $personWriter,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private TransactionManager $transaction,
    ) {}

    public function __invoke(UpdatePersonCommand $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $person = $this->persons->lockById($command->personId) ?? throw new PersonNotFound;

            $account = $this->users->findByPersonId((int) $person->id());
            $this->policy->ensureCanEditPerson($command->actor, $account, array_keys($command->changes));

            $before = $this->personWriter->snapshot($person);
            $person = $this->personWriter->update($person, $command->changes);
            $diff = AuditChanges::diff($before, $this->personWriter->snapshot($person));

            if (! $diff->isEmpty()) {
                $this->audit->log($command->actor->userId, AuditAction::PERSON_UPDATED, 'person', $person->id(), $diff, $command->client);
            }
        });
    }
}
