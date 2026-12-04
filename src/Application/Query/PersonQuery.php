<?php

namespace UserManagement\Application\Query;

use UserManagement\Shared\Application\Pagination\PaginatedResult;

/**
 * Consulta personas (listado y detalle) junto con su cuenta.
 */
interface PersonQuery
{
    /**
     * @return PaginatedResult<array<string, mixed>>
     */
    public function paginate(PersonListCriteria $criteria): PaginatedResult;

    /**
     * @return array<string, mixed>|null
     */
    public function findDetails(int $personId): ?array;
}
