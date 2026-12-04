<?php

namespace UserManagement\Domain\Repository;

use DateTimeImmutable;
use UserManagement\Domain\PasswordReset\PasswordResetToken;

/**
 * Persistencia de tokens de recuperación.
 */
interface PasswordResetTokenRepository
{
    public function save(PasswordResetToken $token): PasswordResetToken;

    /**
     * Invalida los tokens pendientes del usuario.
     */
    public function invalidatePendingForUser(int $userId, DateTimeImmutable $now): void;

    /**
     * Obtiene el token bloqueando su fila (FOR UPDATE).
     */
    public function lockByHash(string $tokenHash): ?PasswordResetToken;
}
