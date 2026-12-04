<?php

namespace UserManagement\Infrastructure\Http\Controllers\Me;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\GetProfile\GetProfileHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Devuelve los datos del usuario autenticado.
 */
final readonly class GetProfileController
{
    public function __construct(
        private GetProfileHandler $handler,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::ok(($this->handler)(RequestContext::actor($request)));
    }
}
