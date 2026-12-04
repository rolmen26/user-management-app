<?php

namespace UserManagement\Infrastructure\Http\Controllers\Users;

use Illuminate\Http\JsonResponse;
use UserManagement\Application\UseCase\ImportUsers\ImportUsersCommand;
use UserManagement\Application\UseCase\ImportUsers\ImportUsersHandler;
use UserManagement\Infrastructure\Http\Requests\ImportUsersRequest;
use UserManagement\Infrastructure\Http\Support\RequestContext;
use UserManagement\Infrastructure\Import\CsvUserRowReader;
use UserManagement\Shared\Infrastructure\Http\ApiResponse;

/**
 * Importa usuarios desde un archivo CSV.
 */
final readonly class ImportUsersController
{
    public function __construct(
        private ImportUsersHandler $handler,
        private CsvUserRowReader $reader,
    ) {}

    public function __invoke(ImportUsersRequest $request): JsonResponse
    {
        // Lee el archivo completo: si es inválido, no se importa ninguna fila.
        $rows = iterator_to_array($this->reader->read($request->file('file')->getRealPath()), true);

        return ApiResponse::ok(($this->handler)(new ImportUsersCommand(
            actor: RequestContext::actor($request),
            rows: $rows,
            client: RequestContext::client($request),
        )));
    }
}
