<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de la tabla role_options (opciones de menú).
 *
 * @property int $id
 * @property string $name
 * @property string $path
 * @property string|null $icon
 * @property int $sort_order
 */
class RoleOptionModel extends Model
{
    protected $table = 'role_options';

    protected $fillable = ['name', 'path', 'icon', 'sort_order'];
}
