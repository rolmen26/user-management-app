<?php

namespace UserManagement\Domain\Service;

use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Genera la parte local del correo a partir de nombres y apellidos (jpiguavel).
 */
final class EmailLocalPartGenerator
{
    /**
     * @throws ValidationError
     */
    public function generate(PersonName $names, PersonName $lastNames): string
    {
        $firstNames = array_values(array_filter(array_map($this->normalize(...), $names->words())));
        $surnames = array_values(array_filter(array_map($this->normalize(...), $lastNames->words())));

        if ($firstNames === [] || $surnames === []) {
            throw new ValidationError('names', 'No se pudo generar el correo a partir de los nombres y apellidos.');
        }

        $secondSurnameInitial = isset($surnames[1]) ? $surnames[1][0] : '';

        return $firstNames[0][0].$surnames[0].$secondSurnameInitial;
    }

    private function normalize(string $word): string
    {
        $ascii = strtr(mb_strtolower($word), [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c',
        ]);

        return preg_replace('/[^a-z]/', '', $ascii) ?? '';
    }
}
