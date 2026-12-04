<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\RevokeUserSessions\RevokeUserSessionsCommand;
use UserManagement\Application\UseCase\RevokeUserSessions\RevokeUserSessionsHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Cierra las sesiones de un usuario.
 */
final readonly class RevokeUserSessionsController
{
    public function __construct(
        private RevokeUserSessionsHandler $handler,
    ) {}

    public function __invoke(Request $request, int $userId): JsonResponse
    {
        $revoked = ($this->handler)(new RevokeUserSessionsCommand(RequestContext::actor($request), $userId, RequestContext::client($request)));

        return ApiResponse::ok(['revoked_sessions' => $revoked]);
    }
}
