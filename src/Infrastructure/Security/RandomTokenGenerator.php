<?php

namespace UserManagement\Infrastructure\Security;

use SensitiveParameter;
use UserManagement\Domain\Interfaces\TokenGenerator;

/**
 * Genera tokens aleatorios y los hashea con SHA-256.
 */
final class RandomTokenGenerator implements TokenGenerator
{
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hash(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
