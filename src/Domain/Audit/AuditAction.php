<?php

namespace UserManagement\Domain\Audit;

/**
 * Acciones administrativas que se auditan.
 */
enum AuditAction: string
{
    case USER_UNBLOCKED = 'USER_UNBLOCKED';
}
