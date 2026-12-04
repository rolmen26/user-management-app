<?php

namespace UserManagement\Application\UseCase\GetUser;

use UserManagement\Application\Query\UserQuery;
use UserManagement\Domain\Exception\UserNotFound;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\Actor;

/**
 * Obtiene el detalle de un usuario.
 */
final readonly class GetUserHandler
{
    public function __construct(
        private UserQuery $query,
        private UserAccessPolicy $policy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Actor $actor, int $userId): array
    {
        $this->policy->ensureCanView($actor, $userId);

        return $this->query->findDetails($userId) ?? throw new UserNotFound;
    }
}
