<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * La persona ya tiene una cuenta.
 */
final class PersonAlreadyHasAccount extends ConflictError
{
    public function __construct(string $message = 'La persona ya tiene una cuenta de usuario.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'PERSON_HAS_ACCOUNT';
    }
}
