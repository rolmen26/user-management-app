<?php

namespace UserManagement\Application\UseCase\CreatePerson;

use UserManagement\Application\Service\PersonWriter;
use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Registra una persona sin cuenta de usuario.
 */
final readonly class CreatePersonHandler
{
    public function __construct(
        private PersonWriter       $personWriter,
        private UserAccessPolicy   $policy,
        private AuditLogger        $audit,
        private TransactionManager $transaction,
    )
    {
    }

    /**
     * @return int Id de la persona creada.
     */
    public function __invoke(CreatePersonCommand $command): int
    {
        $this->policy->ensureIsAdmin($command->actor);

        return $this->transaction->run(function () use ($command): int {
            $person = $this->personWriter->register($command->names, $command->lastNames, $command->identification, $command->birthDate);

            $this->audit->log(
                $command->actor->userId,
                AuditAction::PERSON_CREATED,
                'person',
                $person->id(),
                AuditChanges::of($this->personWriter->snapshot($person)),
                $command->client,
            );

            return (int)$person->id();
        });
    }
}
