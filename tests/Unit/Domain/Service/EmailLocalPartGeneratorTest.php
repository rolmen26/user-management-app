<?php

namespace Tests\Unit\Domain\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UserManagement\Domain\Service\EmailLocalPartGenerator;
use UserManagement\Domain\ValueObject\PersonName;

/**
 * Pruebas de la generación de la parte local del correo.
 */
class EmailLocalPartGeneratorTest extends TestCase
{
    #[DataProvider('names')]
    public function test_generates_the_local_part_from_names(string $names, string $lastNames, string $expected): void
    {
        $generator = new EmailLocalPartGenerator;

        $this->assertSame($expected, $generator->generate(
            PersonName::fromString($names, 'names'),
            PersonName::fromString($lastNames, 'last_names'),
        ));
    }

    public static function names(): array
    {
        return [
            'ejemplo del enunciado' => ['Juan Alberto', 'Piguave Loor', 'jpiguavel'],
            'tildes y eñes' => ['Ángel', 'Núñez Óñate', 'anunezo'],
            'un solo apellido' => ['María', 'Castro', 'mcastro'],
            'apellido con apóstrofe' => ['Luis', "D'Alessandro Paz", 'ldalessandrop'],
            'espacios repetidos' => ['  Ana   Lucía ', 'Torres   Vega', 'atorresv'],
        ];
    }
}
