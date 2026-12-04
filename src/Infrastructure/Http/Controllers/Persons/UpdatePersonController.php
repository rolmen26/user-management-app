<?php

namespace UserManagement\Infrastructure\Http\Controllers\Persons;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\GetPerson\GetPersonHandler;
use UserManagement\Application\UseCase\UpdatePerson\UpdatePersonCommand;
use UserManagement\Application\UseCase\UpdatePerson\UpdatePersonHandler;
use UserManagement\Infrastructure\Http\Requests\UpdatePersonRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Edita una persona.
 */
final readonly class UpdatePersonController
{
    public function __construct(
        private UpdatePersonHandler $updatePerson,
        private GetPersonHandler $getPerson,
    ) {}

    public function __invoke(UpdatePersonRequest $request, int $personId): JsonResponse
    {
        $actor = RequestContext::actor($request);

        ($this->updatePerson)(new UpdatePersonCommand($actor, $personId, $request->changes(), RequestContext::client($request)));

        return ApiResponse::ok(($this->getPerson)($actor, $personId));
    }
}
