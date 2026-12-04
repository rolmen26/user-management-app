<?php

namespace UserManagement\Infrastructure\Http\Controllers\Me;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\GetProfile\GetProfileHandler;
use UserManagement\Application\UseCase\UpdateUser\UpdateUserCommand;
use UserManagement\Application\UseCase\UpdateUser\UpdateUserHandler;
use UserManagement\Infrastructure\Http\Requests\UpdateUserRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Edita los datos del usuario autenticado.
 */
final readonly class UpdateProfileController
{
    public function __construct(
        private UpdateUserHandler $updateUser,
        private GetProfileHandler $getProfile,
    ) {}

    public function __invoke(UpdateUserRequest $request): JsonResponse
    {
        $actor = RequestContext::actor($request);

        ($this->updateUser)(new UpdateUserCommand($actor, $actor->userId, $request->changes(), RequestContext::client($request)));

        return ApiResponse::ok(($this->getProfile)($actor));
    }
}
