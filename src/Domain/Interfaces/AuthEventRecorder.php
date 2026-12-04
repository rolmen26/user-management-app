<?php

namespace UserManagement\Domain\Interfaces;

use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Registra eventos de autenticación.
 */
interface AuthEventRecorder
{
    /**
     * Registra un evento de autenticación.
     *
     * @param  string|null  $identifier  Lo que el usuario escribió como login (nunca la contraseña).
     */
    public function record(
        AuthEventType $type,
        ?int $userId,
        ?string $identifier,
        bool $successful,
        ClientContext $client,
    ): void;
}
