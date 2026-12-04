<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserModelFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use UserManagement\Domain\User\UserStatus;

/**
 * Modelo de la tabla users.
 *
 * @property int $id
 * @property int $person_id
 * @property string $username
 * @property string $email
 * @property string $password
 * @property UserStatus $status
 * @property int $failed_attempts
 * @property CarbonImmutable|null $last_login_at
 * @property PersonModel $person
 * @property Collection<int, RoleModel> $roles
 */
class UserModel extends Model
{
    /** @use HasFactory<UserModelFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'users';

    protected $fillable = ['person_id', 'username', 'email', 'password', 'status', 'failed_attempts', 'last_login_at'];

    /** El hash nunca se serializa. */
    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'failed_attempts' => 'integer',
            'last_login_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(PersonModel::class, 'person_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(RoleModel::class, 'role_user', 'user_id', 'role_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSessionModel::class, 'user_id');
    }

    protected static function newFactory(): UserModelFactory
    {
        return UserModelFactory::new();
    }
}
