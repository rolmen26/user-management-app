<?php

namespace UserManagement\Application\UseCase\ListPersons;

use UserManagement\Application\Query\PersonListCriteria;
use UserManagement\Application\Query\PersonQuery;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\Actor;
use UserManagement\Shared\Application\Pagination\PaginatedResult;

/**
 * Lista personas con filtros, orden y paginación.
 */
final readonly class ListPersonsHandler
{
    public function __construct(
        private PersonQuery $query,
        private UserAccessPolicy $policy,
    ) {}

    /**
     * @return PaginatedResult<array<string, mixed>>
     */
    public function __invoke(Actor $actor, PersonListCriteria $criteria): PaginatedResult
    {
        $this->policy->ensureIsAdmin($actor);

        return $this->query->paginate($criteria);
    }
}
