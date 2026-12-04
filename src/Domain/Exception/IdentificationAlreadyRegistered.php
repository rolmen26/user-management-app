<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * La identificación ya está registrada.
 */
final class IdentificationAlreadyRegistered extends ConflictError
{
    public function __construct(string $message = 'La identificación ya está registrada.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'IDENTIFICATION_TAKEN';
    }
}
