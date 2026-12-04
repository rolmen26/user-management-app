<?php

namespace UserManagement\Domain\User;

/**
 * Estados de una cuenta.
 */
enum UserStatus: string
{
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case BLOCKED = 'BLOCKED';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Activo',
            self::INACTIVE => 'Inactivo',
            self::BLOCKED => 'Bloqueado',
        };
    }

    /**
     * Indica si un administrador puede asignar este estado.
     */
    public function isAssignable(): bool
    {
        return $this !== self::BLOCKED;
    }
}
