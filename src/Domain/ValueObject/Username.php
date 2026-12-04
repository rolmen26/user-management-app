<?php

namespace UserManagement\Domain\ValueObject;

use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Nombre de usuario de 8 a 20 caracteres con una mayúscula y un número.
 */
final readonly class Username
{
    public const FIELD = 'username';

    private const PATTERN = '/^(?=.*[A-Z])(?=.*\d)[A-Za-z0-9]{8,20}$/';

    private function __construct(
        public string $value,
    ) {}

    /**
     * @throws ValidationError
     */
    public static function fromString(string $value): self
    {
        $value = trim($value);

        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new ValidationError(
                self::FIELD,
                'El usuario debe tener entre 8 y 20 caracteres alfanuméricos, al menos una mayúscula y un número.',
            );
        }

        return new self($value);
    }

    public function equals(self $other): bool
    {
        return strcasecmp($this->value, $other->value) === 0;
    }
}
