<?php

namespace UserManagement\Application\UseCase\GetDashboardMetrics;

use UserManagement\Application\Query\DashboardQuery;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\Actor;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Obtiene los indicadores del dashboard del administrador.
 */
final readonly class GetDashboardMetricsHandler
{
    public function __construct(
        private DashboardQuery $query,
        private UserAccessPolicy $policy,
        private Clock $clock,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Actor $actor): array
    {
        $this->policy->ensureIsAdmin($actor);

        return $this->query->metrics($this->clock->now());
    }
}
