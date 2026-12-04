<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ForbiddenError;

/**
 * La cuenta está inactiva.
 */
final class AccountInactive extends ForbiddenError
{
    public function __construct(string $message = 'La cuenta está inactiva. Contacte a un administrador.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ACCOUNT_INACTIVE';
    }
}
