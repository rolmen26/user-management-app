<?php

namespace UserManagement\Application\Query;

use UserManagement\Domain\User\RoleName;

/**
 * Consulta las opciones de menú de un conjunto de roles.
 */
interface MenuQuery
{
    /**
     * Opciones de menú de los roles, ordenadas.
     *
     * @param  list<RoleName>  $roles
     * @return list<array{name: string, path: string, icon: string|null}>
     */
    public function forRoles(array $roles): array;
}
