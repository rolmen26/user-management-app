<?php

namespace UserManagement\Infrastructure\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\ResetPassword\ResetPasswordCommand;
use UserManagement\Application\UseCase\ResetPassword\ResetPasswordHandler;
use UserManagement\Infrastructure\Http\Requests\ResetPasswordRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Restablece la contraseña.
 */
final readonly class ResetPasswordController
{
    public function __construct(
        private ResetPasswordHandler $handler,
    ) {}

    public function __invoke(ResetPasswordRequest $request): JsonResponse
    {
        ($this->handler)(new ResetPasswordCommand(
            token: $request->validated('token'),
            password: $request->validated('password'),
            client: RequestContext::client($request),
        ));

        return ApiResponse::ok(['message' => 'Su contraseña fue actualizada. Inicie sesión con la nueva contraseña.']);
    }
}
