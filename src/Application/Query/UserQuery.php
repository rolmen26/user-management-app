<?php

namespace UserManagement\Application\Query;

use UserManagement\Shared\Application\Pagination\PaginatedResult;

/**
 * Consulta usuarios: listado, detalle y actividad para la bienvenida.
 */
interface UserQuery
{
    /**
     * @return PaginatedResult<array<string, mixed>>
     */
    public function paginate(UserListCriteria $criteria): PaginatedResult;

    /**
     * @return array<string, mixed>|null
     */
    public function findDetails(int $userId): ?array;

    /**
     * Última sesión anterior a la actual e intentos fallidos del usuario.
     *
     * @return array<string, mixed>
     */
    public function activitySummary(int $userId, ?int $currentSessionId): array;
}
