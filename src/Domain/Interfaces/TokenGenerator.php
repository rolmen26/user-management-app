<?php

namespace UserManagement\Domain\Interfaces;

use SensitiveParameter;

/**
 * Genera tokens aleatorios y su hash.
 */
interface TokenGenerator
{
    /**
     * Genera un token aleatorio seguro.
     */
    public function generate(): string;

    /**
     * Calcula el hash del token.
     */
    public function hash(#[SensitiveParameter] string $token): string;
}
