<?php

namespace UserManagement\Domain\Audit;

/**
 * Tipos de eventos de autenticación que se registran.
 */
enum AuthEventType: string
{
    case LOGIN_SUCCESS = 'LOGIN_SUCCESS';
    case LOGIN_FAILED = 'LOGIN_FAILED';
    case LOGIN_REJECTED_ACTIVE_SESSION = 'LOGIN_REJECTED_ACTIVE_SESSION';
    case LOGIN_REJECTED_BLOCKED = 'LOGIN_REJECTED_BLOCKED';
    case LOGIN_REJECTED_INACTIVE = 'LOGIN_REJECTED_INACTIVE';
    case ACCOUNT_LOCKED = 'ACCOUNT_LOCKED';
    case LOGOUT = 'LOGOUT';
    case SESSION_EXPIRED = 'SESSION_EXPIRED';
    case SESSION_REVOKED = 'SESSION_REVOKED';
}
