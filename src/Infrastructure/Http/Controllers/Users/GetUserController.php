<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\GetUser\GetUserHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Devuelve el detalle de un usuario.
 */
final readonly class GetUserController
{
    public function __construct(
        private GetUserHandler $handler,
    ) {}

    public function __invoke(Request $request, int $userId): JsonResponse
    {
        return ApiResponse::ok(($this->handler)(RequestContext::actor($request), $userId));
    }
}
