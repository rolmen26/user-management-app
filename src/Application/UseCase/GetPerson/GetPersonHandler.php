<?php

namespace UserManagement\Application\UseCase\GetPerson;

use UserManagement\Application\Query\PersonQuery;
use UserManagement\Domain\Exception\PersonNotFound;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\Actor;

/**
 * Obtiene el detalle de una persona y su cuenta.
 */
final readonly class GetPersonHandler
{
    public function __construct(
        private PersonQuery $query,
        private UserAccessPolicy $policy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Actor $actor, int $personId): array
    {
        $this->policy->ensureIsAdmin($actor);

        return $this->query->findDetails($personId) ?? throw new PersonNotFound;
    }
}
