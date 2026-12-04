<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\UnauthenticatedError;

/**
 * No hay un token de sesión válido.
 */
final class InvalidSession extends UnauthenticatedError
{
    public function __construct(string $message = 'Debe iniciar sesión.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'UNAUTHENTICATED';
    }
}
