<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\UnauthenticatedError;

/**
 * La sesión expiró.
 */
final class SessionExpired extends UnauthenticatedError
{
    public function __construct(string $message = 'Su sesión expiró. Inicie sesión nuevamente.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'SESSION_EXPIRED';
    }
}
