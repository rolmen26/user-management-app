<?php

namespace UserManagement\Domain\Session;

use DateTimeImmutable;

/**
 * Calcula el vencimiento de una sesión por inactividad y duración máxima.
 */
final readonly class SessionLifetime
{
    public function __construct(
        public int $idleMinutes,
        public int $absoluteMinutes,
        public int $touchIntervalSeconds,
    ) {}

    public function expiresAt(DateTimeImmutable $startedAt, DateTimeImmutable $lastActivityAt): DateTimeImmutable
    {
        $idleLimit = $lastActivityAt->modify("+{$this->idleMinutes} minutes");
        $absoluteLimit = $startedAt->modify("+{$this->absoluteMinutes} minutes");

        return min($idleLimit, $absoluteLimit);
    }

    /**
     * Indica si corresponde renovar la última actividad.
     */
    public function shouldTouch(DateTimeImmutable $lastActivityAt, DateTimeImmutable $now): bool
    {
        return $now->getTimestamp() - $lastActivityAt->getTimestamp() >= $this->touchIntervalSeconds;
    }
}
