<?php

namespace UserManagement\Infrastructure\Http\Controllers\Me;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\GetMenu\GetMenuHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Devuelve el menú del usuario autenticado.
 */
final readonly class GetMenuController
{
    public function __construct(
        private GetMenuHandler $handler,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::ok(($this->handler)(RequestContext::actor($request)));
    }
}
