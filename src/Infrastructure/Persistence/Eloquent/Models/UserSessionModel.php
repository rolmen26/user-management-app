<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UserManagement\Domain\Session\SessionEndReason;

/**
 * Modelo de la tabla user_sessions.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable $last_activity_at
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $ended_at
 * @property SessionEndReason|null $end_reason
 */
class UserSessionModel extends Model
{
    public $timestamps = false;

    protected $table = 'user_sessions';

    protected $fillable = [
        'user_id', 'token_hash', 'ip_address', 'user_agent',
        'started_at', 'last_activity_at', 'expires_at', 'ended_at', 'end_reason',
    ];

    protected $hidden = ['token_hash'];

    /**
     * Sesiones abiertas y no vencidas.
     */
    public function scopeActive(Builder $query, DateTimeInterface $now): void
    {
        $query->whereNull('ended_at')->where('expires_at', '>', $now);
    }

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'last_activity_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'end_reason' => SessionEndReason::class,
        ];
    }
}
