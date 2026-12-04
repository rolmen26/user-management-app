<?php

namespace Tests\Unit\Domain\ValueObject;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UserManagement\Domain\ValueObject\Password;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Pruebas de la política de contraseñas.
 */
class PasswordTest extends TestCase
{
    public function test_accepts_password_that_meets_the_policy(): void
    {
        $this->assertSame('Segura#1', Password::fromString('Segura#1')->value);
    }

    #[DataProvider('invalidPasswords')]
    public function test_rejects_passwords_that_break_the_policy(string $value): void
    {
        $this->expectException(ValidationError::class);

        Password::fromString($value);
    }

    public static function invalidPasswords(): array
    {
        return [
            'menos de 8' => ['Abc#12'],
            'sin mayúscula' => ['segura#12'],
            'sin signo' => ['Segura123'],
            'con espacio' => ['Segura #12'],
        ];
    }

    public function test_never_exposes_the_value_when_dumped(): void
    {
        $this->assertStringNotContainsString('Segura#1', print_r(Password::fromString('Segura#1'), true));
    }
}
