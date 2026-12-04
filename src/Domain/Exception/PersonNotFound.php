<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\NotFoundError;

/**
 * La persona no existe.
 */
final class PersonNotFound extends NotFoundError
{
    public function __construct(string $message = 'La persona no existe.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'PERSON_NOT_FOUND';
    }
}
