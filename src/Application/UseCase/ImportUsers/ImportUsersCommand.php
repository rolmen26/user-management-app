<?php

namespace UserManagement\Application\UseCase\ImportUsers;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para la carga masiva de usuarios.
 *
 * @immutable
 */
final readonly class ImportUsersCommand
{
    /**
     * @param  iterable<int, array<string, string|null>>  $rows  Número de línea => columnas del archivo.
     */
    public function __construct(
        public Actor $actor,
        public iterable $rows,
        public ClientContext $client,
    ) {}
}
