<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * La contraseña actual no es correcta.
 */
final class CurrentPasswordMismatch extends ValidationError
{
    public function __construct()
    {
        parent::__construct('current_password', 'La contraseña actual no es correcta.');
    }
}
