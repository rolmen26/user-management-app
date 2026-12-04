<?php

namespace UserManagement\Domain\Audit;

/**
 * Acciones administrativas que se auditan.
 */
enum AuditAction: string
{
    case USER_CREATED = 'USER_CREATED';
    case USER_UPDATED = 'USER_UPDATED';
    case USER_DELETED = 'USER_DELETED';
    case USER_STATUS_CHANGED = 'USER_STATUS_CHANGED';
    case USER_UNBLOCKED = 'USER_UNBLOCKED';
    case USER_SESSIONS_REVOKED = 'USER_SESSIONS_REVOKED';
    case USER_PASSWORD_CHANGED = 'USER_PASSWORD_CHANGED';
}
