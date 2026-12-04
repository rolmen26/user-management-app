<?php

namespace UserManagement\Infrastructure\Http\Controllers\Persons;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\ListPersons\ListPersonsHandler;
use UserManagement\Infrastructure\Http\Requests\ListPersonsRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Lista personas.
 */
final readonly class ListPersonsController
{
    public function __construct(
        private ListPersonsHandler $handler,
    ) {}

    public function __invoke(ListPersonsRequest $request): JsonResponse
    {
        $page = ($this->handler)(RequestContext::actor($request), $request->toCriteria());

        return ApiResponse::ok($page->items, $page->meta());
    }
}
