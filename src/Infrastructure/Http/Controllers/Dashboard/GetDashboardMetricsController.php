<?php

namespace UserManagement\Infrastructure\Http\Controllers\Dashboard;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\GetDashboardMetrics\GetDashboardMetricsHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Devuelve los indicadores del dashboard.
 */
final readonly class GetDashboardMetricsController
{
    public function __construct(
        private GetDashboardMetricsHandler $handler,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::ok(($this->handler)(RequestContext::actor($request)));
    }
}
