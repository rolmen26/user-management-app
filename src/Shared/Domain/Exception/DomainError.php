<?php

namespace UserManagement\Shared\Domain\Exception;

use DomainException;

/**
 * Base de los errores de negocio, con un código estable para la API.
 */
abstract class DomainError extends DomainException
{
    /**
     * Código de error para la API.
     */
    abstract public function errorCode(): string;

    /**
     * Datos adicionales del error (sin secretos).
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }
}
