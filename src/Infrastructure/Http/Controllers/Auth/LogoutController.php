<?php

namespace UserManagement\Infrastructure\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\Logout\LogoutCommand;
use UserManagement\Application\UseCase\Logout\LogoutHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Cierra la sesión actual.
 */
final readonly class LogoutController
{
    public function __construct(
        private LogoutHandler $handler,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        ($this->handler)(new LogoutCommand(RequestContext::actor($request), RequestContext::client($request)));

        return ApiResponse::noContent();
    }
}
