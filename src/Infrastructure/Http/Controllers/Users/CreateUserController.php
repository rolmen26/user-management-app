<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\CreateUser\CreateUserCommand;
use UserManagement\Application\UseCase\CreateUser\CreateUserHandler;
use UserManagement\Application\UseCase\GetUser\GetUserHandler;
use UserManagement\Infrastructure\Http\Requests\CreateUserRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Crea un usuario.
 */
final readonly class CreateUserController
{
    public function __construct(
        private CreateUserHandler $createUser,
        private GetUserHandler $getUser,
    ) {}

    public function __invoke(CreateUserRequest $request): JsonResponse
    {
        $actor = RequestContext::actor($request);

        $userId = ($this->createUser)(new CreateUserCommand(
            actor: $actor,
            names: $request->validated('names'),
            lastNames: $request->validated('last_names'),
            identification: $request->validated('identification'),
            birthDate: $request->validated('birth_date'),
            username: $request->validated('username'),
            password: $request->validated('password'),
            client: RequestContext::client($request),
        ));

        return ApiResponse::created(($this->getUser)($actor, $userId));
    }
}
