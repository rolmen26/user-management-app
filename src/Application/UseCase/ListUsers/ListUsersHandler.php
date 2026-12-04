<?php

namespace UserManagement\Application\UseCase\ListUsers;

use UserManagement\Application\Query\UserListCriteria;
use UserManagement\Application\Query\UserQuery;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\Actor;
use UserManagement\Shared\Application\Pagination\PaginatedResult;

/**
 * Lista usuarios con filtros, orden y paginación.
 */
final readonly class ListUsersHandler
{
    public function __construct(
        private UserQuery $query,
        private UserAccessPolicy $policy,
    ) {}

    /**
     * @return PaginatedResult<array<string, mixed>>
     */
    public function __invoke(Actor $actor, UserListCriteria $criteria): PaginatedResult
    {
        $this->policy->ensureIsAdmin($actor);

        return $this->query->paginate($criteria);
    }
}
