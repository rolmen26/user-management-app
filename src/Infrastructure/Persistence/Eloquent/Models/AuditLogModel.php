<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de la tabla audit_logs.
 */
class AuditLogModel extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    protected $fillable = ['actor_user_id', 'action', 'target_type', 'target_id', 'changes', 'ip_address', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }
}
