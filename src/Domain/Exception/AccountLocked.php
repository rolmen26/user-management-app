<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\LockedError;

/**
 * La cuenta está bloqueada por intentos fallidos.
 */
final class AccountLocked extends LockedError
{
    public function __construct(string $message = 'La cuenta está bloqueada por intentos fallidos. Contacte a un administrador.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ACCOUNT_LOCKED';
    }
}
