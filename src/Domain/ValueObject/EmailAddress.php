<?php

namespace UserManagement\Domain\ValueObject;

use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Correo electrónico válido en minúsculas.
 */
final readonly class EmailAddress
{
    public const FIELD = 'email';

    private function __construct(
        public string $value,
    ) {}

    /**
     * @throws ValidationError
     */
    public static function fromString(string $value): self
    {
        $value = mb_strtolower(trim($value));

        if (mb_strlen($value) > 120 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationError(self::FIELD, 'El correo electrónico no es válido.');
        }

        return new self($value);
    }
}
