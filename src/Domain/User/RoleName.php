<?php

namespace UserManagement\Domain\User;

/**
 * Roles del sistema.
 */
enum RoleName: string
{
    case ADMIN = 'ADMIN';
    case USER = 'USER';
}
