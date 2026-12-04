<?php

namespace UserManagement\Domain\Interfaces;

use SensitiveParameter;
use UserManagement\Domain\ValueObject\EmailAddress;

/**
 * Envía el enlace de recuperación de contraseña.
 */
interface PasswordResetNotifier
{
    public function send(EmailAddress $email, #[SensitiveParameter] string $plainToken, int $ttlMinutes): void;
}
