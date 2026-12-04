<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(RoleModel::class, 'role_role_option', 'role_option_id', 'role_id');
    }
}
