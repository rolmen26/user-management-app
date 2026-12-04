<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\DeleteUser\DeleteUserCommand;
use UserManagement\Application\UseCase\DeleteUser\DeleteUserHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Elimina un usuario.
 */
final readonly class DeleteUserController
{
    public function __construct(
        private DeleteUserHandler $handler,
    ) {}

    public function __invoke(Request $request, int $userId): JsonResponse
    {
        ($this->handler)(new DeleteUserCommand(RequestContext::actor($request), $userId, RequestContext::client($request)));

        return ApiResponse::noContent();
    }
}
