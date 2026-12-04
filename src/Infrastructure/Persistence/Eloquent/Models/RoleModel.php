<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Modelo de la tabla roles.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 */
class RoleModel extends Model
{
    protected $table = 'roles';

    protected $fillable = ['name', 'description'];

    public function options(): BelongsToMany
    {
        return $this->belongsToMany(RoleOptionModel::class, 'role_role_option', 'role_id', 'role_option_id');
    }
}
