<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Queries;

use Illuminate\Database\Eloquent\Builder;
use UserManagement\Application\Query\MenuQuery;
use UserManagement\Domain\User\RoleName;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleOptionModel;

/**
 * Consulta las opciones de menú de los roles indicados.
 */
final class EloquentMenuQuery implements MenuQuery
{
    public function forRoles(array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        return RoleOptionModel::query()
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', array_map(fn (RoleName $role) => $role->value, $roles)))
            ->orderBy('sort_order')
            ->get(['name', 'path', 'icon'])
            ->map(fn (RoleOptionModel $option) => ['name' => $option->name, 'path' => $option->path, 'icon' => $option->icon])
            ->all();
    }
}
