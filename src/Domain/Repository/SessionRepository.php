<?php

namespace UserManagement\Domain\Repository;

use DateTimeImmutable;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\Session\UserSession;

/**
 * Persistencia de sesiones.
 */
interface SessionRepository
{
    public function findById(int $id): ?UserSession;

    public function findOpenForUser(int $userId): ?UserSession;

    public function findByTokenHash(string $tokenHash): ?UserSession;

    /**
     * Guarda la sesión.
     */
    public function save(UserSession $session): UserSession;

    /**
     * Cierra todas las sesiones abiertas del usuario.
     *
     * @return int Cantidad de sesiones cerradas.
     */
    public function endAllForUser(int $userId, SessionEndReason $reason, DateTimeImmutable $now): int;
}
