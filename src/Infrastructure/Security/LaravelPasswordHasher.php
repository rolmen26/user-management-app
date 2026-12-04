<?php

namespace UserManagement\Infrastructure\Security;

use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;
use UserManagement\Domain\Interfaces\PasswordHasher;

/**
 * Hashea y verifica contraseñas con el hasher de Laravel.
 */
final class LaravelPasswordHasher implements PasswordHasher
{
    private ?string $dummyHash = null;

    public function __construct(
        private readonly Hasher $hasher,
    ) {}

    public function hash(#[SensitiveParameter] string $plain): string
    {
        return $this->hasher->make($plain);
    }

    public function verify(#[SensitiveParameter] string $plain, string $hash): bool
    {
        return $this->hasher->check($plain, $hash);
    }

    public function verifyAgainstDummy(#[SensitiveParameter] string $plain): void
    {
        $this->dummyHash ??= $this->hasher->make('dummy-password-for-constant-time');
        $this->hasher->check($plain, $this->dummyHash);
    }
}
