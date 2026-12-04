<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * La cuenta no está bloqueada.
 */
final class UserNotBlocked extends ConflictError
{
    public function __construct(string $message = 'La cuenta no está bloqueada.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'USER_NOT_BLOCKED';
    }
}
