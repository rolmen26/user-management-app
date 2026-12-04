<?php

namespace Tests\Unit\Domain\ValueObject;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Pruebas de la validación de la identificación.
 */
class IdentificationTest extends TestCase
{
    public function test_accepts_the_example_from_the_specification(): void
    {
        $this->assertSame('1203574901', Identification::fromString('1203574901')->value);
    }

    public function test_accepts_three_equal_consecutive_digits(): void
    {
        $this->assertSame('1112345678', Identification::fromString('1112345678')->value);
    }

    #[DataProvider('invalidIdentifications')]
    public function test_rejects_invalid_identifications(string $value): void
    {
        $this->expectException(ValidationError::class);

        Identification::fromString($value);
    }

    public static function invalidIdentifications(): array
    {
        return [
            'menos de 10 dígitos' => ['123456789'],
            'más de 10 dígitos' => ['12345678901'],
            'con letras' => ['12345A7890'],
            'cuatro iguales al inicio' => ['1111234567'],
            'cuatro iguales en medio' => ['1230000789'],
            'cuatro iguales al final' => ['1234569999'],
        ];
    }
}
