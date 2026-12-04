<?php

namespace UserManagement\Infrastructure\Http\Rules;

use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Domain\ValueObject\Password;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Domain\ValueObject\Username;

/**
 * Reglas de validación compartidas de usuarios y personas.
 */
final class UserRules
{
    public static function name(string $field): ValueObjectRule
    {
        return new ValueObjectRule(fn (string $value) => PersonName::fromString($value, $field));
    }

    public static function identification(): ValueObjectRule
    {
        return new ValueObjectRule(fn (string $value) => Identification::fromString($value));
    }

    public static function username(): ValueObjectRule
    {
        return new ValueObjectRule(fn (string $value) => Username::fromString($value));
    }

    public static function password(): ValueObjectRule
    {
        return new ValueObjectRule(fn (string $value) => Password::fromString($value));
    }

    /**
     * @return list<mixed>
     */
    public static function birthDate(): array
    {
        return ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'];
    }

    /**
     * Mensajes comunes de los requests de usuarios y personas.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'birth_date.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'birth_date.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ];
    }
}
