<?php

namespace UserManagement\Domain\Session;

/**
 * Motivos por los que termina una sesión.
 */
enum SessionEndReason: string
{
    case LOGOUT = 'LOGOUT';
    case EXPIRED = 'EXPIRED';
    case REVOKED = 'REVOKED';
    case PASSWORD_RESET = 'PASSWORD_RESET';
}
