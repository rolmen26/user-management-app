<?php

namespace UserManagement\Domain\Interfaces;

use SensitiveParameter;

/**
 * Genera y verifica hashes de contraseñas.
 */
interface PasswordHasher
{
    public function hash(#[SensitiveParameter] string $plain): string;

    public function verify(#[SensitiveParameter] string $plain, string $hash): bool;

    /**
     * Simula una verificación para igualar el tiempo de respuesta cuando la cuenta no existe.
     */
    public function verifyAgainstDummy(#[SensitiveParameter] string $plain): void;
}
