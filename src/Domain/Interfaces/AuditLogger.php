<?php

namespace UserManagement\Domain\Interfaces;

use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Registra acciones administrativas.
 */
interface AuditLogger
{
    public function log(
        ?int $actorUserId,
        AuditAction $action,
        string $targetType,
        ?int $targetId,
        AuditChanges $changes,
        ClientContext $client,
    ): void;
}
