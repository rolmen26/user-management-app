<?php

namespace UserManagement\Infrastructure\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\Login\LoginCommand;
use UserManagement\Application\UseCase\Login\LoginHandler;
use UserManagement\Infrastructure\Http\Requests\LoginRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Inicia sesión.
 */
final readonly class LoginController
{
    public function __construct(
        private LoginHandler $handler,
    ) {}

    public function __invoke(LoginRequest $request): JsonResponse
    {
        $session = ($this->handler)(new LoginCommand(
            identifier: $request->validated('identifier'),
            password: $request->validated('password'),
            client: RequestContext::client($request),
        ));

        return ApiResponse::ok($session->toArray());
    }
}
