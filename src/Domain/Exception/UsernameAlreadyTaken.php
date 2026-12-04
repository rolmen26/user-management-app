<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * El nombre de usuario ya está en uso.
 */
final class UsernameAlreadyTaken extends ConflictError
{
    public function __construct(string $message = 'El nombre de usuario ya está en uso.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'USERNAME_TAKEN';
    }
}
