<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\UnauthenticatedError;

/**
 * La sesión fue cerrada.
 */
final class SessionRevoked extends UnauthenticatedError
{
    public function __construct(string $message = 'Su sesión fue cerrada. Inicie sesión nuevamente.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'SESSION_REVOKED';
    }
}
