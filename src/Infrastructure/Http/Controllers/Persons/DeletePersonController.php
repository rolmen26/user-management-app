<?php

namespace UserManagement\Infrastructure\Http\Controllers\Persons;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\DeletePerson\DeletePersonCommand;
use UserManagement\Application\UseCase\DeletePerson\DeletePersonHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Elimina una persona.
 */
final readonly class DeletePersonController
{
    public function __construct(
        private DeletePersonHandler $handler,
    ) {}

    public function __invoke(Request $request, int $personId): JsonResponse
    {
        ($this->handler)(new DeletePersonCommand(RequestContext::actor($request), $personId, RequestContext::client($request)));

        return ApiResponse::noContent();
    }
}
