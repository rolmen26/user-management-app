<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de la tabla password_reset_tokens.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $used_at
 */
class PasswordResetTokenModel extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'password_reset_tokens';

    protected $fillable = ['user_id', 'token_hash', 'expires_at', 'used_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'used_at' => 'immutable_datetime',
        ];
    }
}
