<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\UnblockUser\UnblockUserCommand;
use UserManagement\Application\UseCase\UnblockUser\UnblockUserHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Desbloquea una cuenta.
 */
final readonly class UnblockUserController
{
    public function __construct(
        private UnblockUserHandler $handler,
    ) {}

    public function __invoke(Request $request, int $userId): JsonResponse
    {
        ($this->handler)(new UnblockUserCommand(RequestContext::actor($request), $userId, RequestContext::client($request)));

        return ApiResponse::ok(['message' => 'La cuenta fue desbloqueada.']);
    }
}
