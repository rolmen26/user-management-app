<?php

namespace UserManagement\Application\Config;

use UserManagement\Domain\Session\SessionLifetime;

/**
 * Parámetros de seguridad: intentos máximos, vigencia de tokens y de sesiones.
 */
final readonly class SecuritySettings
{
    public function __construct(
        public int $maxFailedAttempts,
        public int $passwordResetTtlMinutes,
        public SessionLifetime $sessionLifetime,
    ) {}
}
