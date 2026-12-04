<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * La persona tiene una cuenta vigente y no se puede eliminar.
 */
final class PersonHasActiveAccount extends ConflictError
{
    public function __construct(string $message = 'La persona tiene una cuenta de usuario activa. Elimine primero la cuenta.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'PERSON_HAS_ACTIVE_ACCOUNT';
    }
}
