<?php

namespace UserManagement\Domain\ValueObject;

use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Identificación de 10 dígitos sin cuatro iguales consecutivos.
 */
final readonly class Identification
{
    public const FIELD = 'identification';

    private function __construct(
        public string $value,
    ) {}

    /**
     * @throws ValidationError
     */
    public static function fromString(string $value): self
    {
        $value = trim($value);

        if (preg_match('/^\d{10}$/', $value) !== 1) {
            throw new ValidationError(self::FIELD, 'La identificación debe tener exactamente 10 dígitos.');
        }

        if (preg_match('/(\d)\1{3}/', $value) === 1) {
            throw new ValidationError(self::FIELD, 'La identificación no puede tener cuatro dígitos iguales consecutivos.');
        }

        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
