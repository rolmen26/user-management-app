<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * El usuario ya tiene una sesión activa.
 */
final class ActiveSessionExists extends ConflictError
{
    public function __construct(string $message = 'Ya existe una sesión activa para este usuario. Cierre la sesión actual antes de iniciar otra.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ACTIVE_SESSION_EXISTS';
    }
}
