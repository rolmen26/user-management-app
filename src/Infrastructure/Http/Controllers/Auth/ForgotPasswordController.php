<?php

namespace UserManagement\Infrastructure\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\RequestPasswordReset\RequestPasswordResetCommand;
use UserManagement\Application\UseCase\RequestPasswordReset\RequestPasswordResetHandler;
use UserManagement\Infrastructure\Http\Requests\ForgotPasswordRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Solicita la recuperación de contraseña.
 */
final readonly class ForgotPasswordController
{
    public const MESSAGE = 'Si el correo está registrado, recibirá un enlace para restablecer su contraseña.';

    public function __construct(
        private RequestPasswordResetHandler $handler,
    ) {}

    public function __invoke(ForgotPasswordRequest $request): JsonResponse
    {
        ($this->handler)(new RequestPasswordResetCommand(
            email: $request->validated('email'),
            client: RequestContext::client($request),
        ));

        return ApiResponse::accepted(self::MESSAGE);
    }
}
