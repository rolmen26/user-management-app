<?php

namespace UserManagement\Application\Query;

use DateTimeImmutable;

/**
 * Consulta los indicadores del dashboard.
 */
interface DashboardQuery
{
    /**
     * Indicadores de cuentas, sesiones e intentos fallidos.
     *
     * @return array<string, mixed>
     */
    public function metrics(DateTimeImmutable $now): array;
}
