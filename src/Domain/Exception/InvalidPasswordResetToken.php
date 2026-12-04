<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * El token de recuperación no es válido o expiró.
 */
final class InvalidPasswordResetToken extends ValidationError
{
    public function __construct()
    {
        parent::__construct('token', 'El enlace de recuperación no es válido o ya expiró.');
    }

    public function errorCode(): string
    {
        return 'INVALID_RESET_TOKEN';
    }
}
