<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de la tabla auth_events.
 */
class AuthEventModel extends Model
{
    public $timestamps = false;

    protected $table = 'auth_events';

    protected $fillable = ['user_id', 'identifier', 'event', 'successful', 'ip_address', 'user_agent', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'successful' => 'boolean',
            'occurred_at' => 'immutable_datetime',
        ];
    }
}
