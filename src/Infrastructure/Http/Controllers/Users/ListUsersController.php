<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\ListUsers\ListUsersHandler;
use UserManagement\Infrastructure\Http\Requests\ListUsersRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Lista usuarios.
 */
final readonly class ListUsersController
{
    public function __construct(
        private ListUsersHandler $handler,
    ) {}

    public function __invoke(ListUsersRequest $request): JsonResponse
    {
        $page = ($this->handler)(RequestContext::actor($request), $request->toCriteria());

        return ApiResponse::ok($page->items, $page->meta());
    }
}
