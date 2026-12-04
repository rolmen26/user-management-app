<?php

namespace Tests\Unit\Domain\ValueObject;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Pruebas de la validación del nombre de usuario.
 */
class UsernameTest extends TestCase
{
    #[DataProvider('validUsernames')]
    public function test_accepts_valid_usernames(string $value): void
    {
        $this->assertSame($value, Username::fromString($value)->value);
    }

    #[DataProvider('invalidUsernames')]
    public function test_rejects_invalid_usernames(string $value): void
    {
        $this->expectException(ValidationError::class);

        Username::fromString($value);
    }

    public static function validUsernames(): array
    {
        return [
            'mínimo 8' => ['Abcdefg1'],
            'máximo 20' => ['Abcdefghijklmnopqr12'],
            'mayúscula al final' => ['abcdefg1Z'],
        ];
    }

    public static function invalidUsernames(): array
    {
        return [
            'menos de 8' => ['Abcde1'],
            'más de 20' => ['Abcdefghijklmnopqrs12'],
            'sin mayúscula' => ['abcdefg1'],
            'sin número' => ['Abcdefgh'],
            'con símbolo' => ['Abcdef1!'],
            'con espacio' => ['Abc def1'],
        ];
    }

    public function test_comparison_ignores_case(): void
    {
        $this->assertTrue(Username::fromString('Usuario01')->equals(Username::fromString('USUARIO01')));
    }
}
