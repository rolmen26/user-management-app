<?php

namespace UserManagement\Application\Support;

use DateTimeImmutable;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Convierte fechas AAAA-MM-DD en objetos de fecha.
 */
final class DateInput
{
    /**
     * @throws ValidationError
     */
    public static function parse(?string $value, string $field): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new ValidationError($field, 'La fecha debe tener el formato AAAA-MM-DD.');
        }

        return $date;
    }
}
