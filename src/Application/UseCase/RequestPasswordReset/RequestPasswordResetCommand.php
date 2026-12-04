<?php

namespace UserManagement\Application\UseCase\RequestPasswordReset;

use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Correo para solicitar la recuperación de contraseña.
 *
 * @immutable
 */
final readonly class RequestPasswordResetCommand
{
    public function __construct(
        public string $email,
        public ClientContext $client,
    ) {}
}
