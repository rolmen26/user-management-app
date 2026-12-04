<?php

namespace UserManagement\Application\UseCase\GetProfile;

use UserManagement\Application\Query\UserQuery;
use UserManagement\Domain\Exception\UserNotFound;
use UserManagement\Domain\User\Actor;

/**
 * Obtiene los datos y la actividad del usuario autenticado.
 */
final readonly class GetProfileHandler
{
    public function __construct(
        private UserQuery $query,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Actor $actor): array
    {
        $user = $this->query->findDetails($actor->userId) ?? throw new UserNotFound;

        return [...$user, 'activity' => $this->query->activitySummary($actor->userId, $actor->sessionId)];
    }
}
