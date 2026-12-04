<?php

namespace UserManagement\Domain\ValueObject;

use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Nombres o apellidos válidos de una persona.
 */
final readonly class PersonName
{
    private function __construct(
        public string $value,
    ) {}

    /**
     * @throws ValidationError
     */
    public static function fromString(string $value, string $field): self
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        $length = mb_strlen($value);

        if ($length < 2 || $length > 60 || preg_match("/^[\p{L}][\p{L} '\-]*$/u", $value) !== 1) {
            throw new ValidationError($field, 'Debe contener solo letras y tener entre 2 y 60 caracteres.');
        }

        return new self($value);
    }

    /**
     * Palabras del nombre.
     *
     * @return list<string>
     */
    public function words(): array
    {
        return explode(' ', $this->value);
    }
}
