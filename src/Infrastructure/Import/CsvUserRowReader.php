<?php

namespace UserManagement\Infrastructure\Import;

use Generator;
use SplFileObject;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Lee las filas del CSV de carga masiva.
 */
final class CsvUserRowReader
{
    public const REQUIRED_COLUMNS = ['names', 'last_names', 'identification', 'username'];

    public const OPTIONAL_COLUMNS = ['birth_date'];

    public const MAX_ROWS = 1000;

    /**
     * @return Generator<int, array<string, string|null>> Número de línea => fila.
     *
     * @throws ValidationError Si faltan columnas o el archivo excede el máximo.
     */
    public function read(string $path): Generator
    {
        $file = new SplFileObject($path);
        $delimiter = $this->detectDelimiter((string) $file->fgets());
        $file->rewind();
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl($delimiter, '"', '\\');

        $header = null;
        $rows = 0;

        foreach ($file as $index => $columns) {
            if (! is_array($columns) || $columns === [null]) {
                continue;
            }

            if ($header === null) {
                $header = $this->parseHeader($columns);

                continue;
            }

            if (++$rows > self::MAX_ROWS) {
                throw new ValidationError('file', 'El archivo supera el máximo de '.self::MAX_ROWS.' filas.');
            }

            $values = array_map(fn ($v) => $v === null ? null : trim((string) $v), $columns);
            $row = [];

            foreach ($header as $position => $name) {
                $row[$name] = ($values[$position] ?? '') === '' ? null : $values[$position];
            }

            yield $index + 1 => $row;
        }

        if ($header === null) {
            throw new ValidationError('file', 'El archivo está vacío.');
        }
    }

    /**
     * @param  list<string|null>  $columns
     * @return array<int, string>
     */
    private function parseHeader(array $columns): array
    {
        $header = array_map(
            fn ($c) => mb_strtolower(trim(str_replace("\u{FEFF}", '', (string) $c))),
            $columns,
        );

        $missing = array_diff(self::REQUIRED_COLUMNS, $header);

        if ($missing !== []) {
            throw new ValidationError('file', 'Faltan columnas en el archivo: '.implode(', ', $missing).'.');
        }

        return array_filter($header, fn (string $name) => in_array($name, [...self::REQUIRED_COLUMNS, ...self::OPTIONAL_COLUMNS], true));
    }

    private function detectDelimiter(string $firstLine): string
    {
        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }
}
