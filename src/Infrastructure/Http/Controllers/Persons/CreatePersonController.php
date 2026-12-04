<?php

namespace UserManagement\Infrastructure\Http\Controllers\Persons;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\CreatePerson\CreatePersonCommand;
use UserManagement\Application\UseCase\CreatePerson\CreatePersonHandler;
use UserManagement\Application\UseCase\GetPerson\GetPersonHandler;
use UserManagement\Infrastructure\Http\Requests\CreatePersonRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Registra una persona.
 */
final readonly class CreatePersonController
{
    public function __construct(
        private CreatePersonHandler $createPerson,
        private GetPersonHandler $getPerson,
    ) {}

    public function __invoke(CreatePersonRequest $request): JsonResponse
    {
        $actor = RequestContext::actor($request);

        $personId = ($this->createPerson)(new CreatePersonCommand(
            actor: $actor,
            names: $request->validated('names'),
            lastNames: $request->validated('last_names'),
            identification: $request->validated('identification'),
            birthDate: $request->validated('birth_date'),
            client: RequestContext::client($request),
        ));

        return ApiResponse::created(($this->getPerson)($actor, $personId));
    }
}
