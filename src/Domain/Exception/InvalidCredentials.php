<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\UnauthenticatedError;

/**
 * Usuario o contraseña incorrectos.
 */
final class InvalidCredentials extends UnauthenticatedError
{
    public function __construct(string $message = 'Credenciales inválidas.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'INVALID_CREDENTIALS';
    }
}
