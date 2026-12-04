<?php

namespace UserManagement\Infrastructure\Audit;

use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\ValueObject\ClientContext;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\AuditLogModel;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Guarda las acciones administrativas en audit_logs.
 */
final readonly class EloquentAuditLogger implements AuditLogger
{
    public function __construct(
        private Clock $clock,
    ) {}

    public function log(
        ?int $actorUserId,
        AuditAction $action,
        string $targetType,
        ?int $targetId,
        AuditChanges $changes,
        ClientContext $client,
    ): void {
        AuditLogModel::query()->create([
            'actor_user_id' => $actorUserId,
            'action' => $action->value,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'changes' => $changes->isEmpty() ? null : $changes->values,
            'ip_address' => $client->ipAddress,
            'occurred_at' => $this->clock->now(),
        ]);
    }
}
