<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\NotFoundError;

/**
 * El usuario no existe.
 */
final class UserNotFound extends NotFoundError
{
    public function __construct(string $message = 'El usuario no existe.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'USER_NOT_FOUND';
    }
}
