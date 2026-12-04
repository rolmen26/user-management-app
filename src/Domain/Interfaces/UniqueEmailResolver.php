<?php

namespace UserManagement\Domain\Interfaces;

use UserManagement\Domain\ValueObject\EmailAddress;

/**
 * Obtiene un correo libre agregando un sufijo numérico si hace falta.
 */
interface UniqueEmailResolver
{
    /**
     * Devuelve el primer correo libre para la parte local; usar dentro de la transacción del alta.
     */
    public function resolve(string $localPart): EmailAddress;
}
