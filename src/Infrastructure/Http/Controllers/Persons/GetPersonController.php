<?php

namespace UserManagement\Infrastructure\Http\Controllers\Persons;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use UserManagement\Application\UseCase\GetPerson\GetPersonHandler;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Devuelve el detalle de una persona.
 */
final readonly class GetPersonController
{
    public function __construct(
        private GetPersonHandler $handler,
    ) {}

    public function __invoke(Request $request, int $personId): JsonResponse
    {
        return ApiResponse::ok(($this->handler)(RequestContext::actor($request), $personId));
    }
}
