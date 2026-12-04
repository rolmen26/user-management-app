<?php

namespace UserManagement\Domain\Exception;

use UserManagement\Shared\Domain\Exception\ConflictError;

/**
 * No se pudo generar un correo único.
 */
final class EmailGenerationFailed extends ConflictError
{
    public function __construct(string $message = 'No se pudo generar un correo único. Intente nuevamente.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'EMAIL_GENERATION_FAILED';
    }
}
