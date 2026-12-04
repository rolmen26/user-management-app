<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\GetUser\GetUserHandler;
use UserManagement\Application\UseCase\UpdateUser\UpdateUserCommand;
use UserManagement\Application\UseCase\UpdateUser\UpdateUserHandler;
use UserManagement\Infrastructure\Http\Requests\UpdateUserRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Edita un usuario.
 */
final readonly class UpdateUserController
{
    public function __construct(
        private UpdateUserHandler $updateUser,
        private GetUserHandler $getUser,
    ) {}

    public function __invoke(UpdateUserRequest $request, int $userId): JsonResponse
    {
        $actor = RequestContext::actor($request);

        ($this->updateUser)(new UpdateUserCommand($actor, $userId, $request->changes(), RequestContext::client($request)));

        return ApiResponse::ok(($this->getUser)($actor, $userId));
    }
}
