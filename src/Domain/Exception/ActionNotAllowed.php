<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ForbiddenError;

/**
 * El usuario no tiene permiso para la acción.
 */
final class ActionNotAllowed extends ForbiddenError
{
    public function __construct(string $message = 'No tiene permiso para realizar esta acción.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'FORBIDDEN';
    }
}
