<?php

namespace UserManagement\Domain\Session;

use DateTimeImmutable;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Sesión de un usuario identificada por el hash de su token.
 */
final class UserSession
{
    private function __construct(
        private ?int $id,
        private readonly int $userId,
        private readonly string $tokenHash,
        private readonly ClientContext $client,
        private readonly DateTimeImmutable $startedAt,
        private DateTimeImmutable $lastActivityAt,
        private DateTimeImmutable $expiresAt,
        private ?DateTimeImmutable $endedAt,
        private ?SessionEndReason $endReason,
    ) {}

    public static function start(
        int $userId,
        string $tokenHash,
        ClientContext $client,
        SessionLifetime $lifetime,
        DateTimeImmutable $now,
    ): self {
        return new self(null, $userId, $tokenHash, $client, $now, $now, $lifetime->expiresAt($now, $now), null, null);
    }

    public static function fromPersistence(
        int $id,
        int $userId,
        string $tokenHash,
        ClientContext $client,
        DateTimeImmutable $startedAt,
        DateTimeImmutable $lastActivityAt,
        DateTimeImmutable $expiresAt,
        ?DateTimeImmutable $endedAt,
        ?SessionEndReason $endReason,
    ): self {
        return new self($id, $userId, $tokenHash, $client, $startedAt, $lastActivityAt, $expiresAt, $endedAt, $endReason);
    }

    public function isOpen(): bool
    {
        return $this->endedAt === null;
    }

    public function isExpiredAt(DateTimeImmutable $now): bool
    {
        return $this->expiresAt <= $now;
    }

    /**
     * Renueva la actividad si corresponde.
     *
     * @return bool true si hubo cambios que persistir.
     */
    public function touch(SessionLifetime $lifetime, DateTimeImmutable $now): bool
    {
        if (! $lifetime->shouldTouch($this->lastActivityAt, $now)) {
            return false;
        }

        $this->lastActivityAt = $now;
        $this->expiresAt = $lifetime->expiresAt($this->startedAt, $now);

        return true;
    }

    public function end(SessionEndReason $reason, DateTimeImmutable $now): void
    {
        if (! $this->isOpen()) {
            return;
        }

        $this->endedAt = $now;
        $this->endReason = $reason;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function tokenHash(): string
    {
        return $this->tokenHash;
    }

    public function client(): ClientContext
    {
        return $this->client;
    }

    public function startedAt(): DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function lastActivityAt(): DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function endedAt(): ?DateTimeImmutable
    {
        return $this->endedAt;
    }

    public function endReason(): ?SessionEndReason
    {
        return $this->endReason;
    }
}
