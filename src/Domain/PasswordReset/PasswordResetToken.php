<?php

namespace UserManagement\Domain\PasswordReset;

use DateTimeImmutable;

/**
 * Token de recuperación de contraseña de un solo uso.
 */
final class PasswordResetToken
{
    private function __construct(
        private ?int $id,
        private readonly int $userId,
        private readonly string $tokenHash,
        private readonly DateTimeImmutable $expiresAt,
        private ?DateTimeImmutable $usedAt,
    ) {}

    public static function issue(int $userId, string $tokenHash, int $ttlMinutes, DateTimeImmutable $now): self
    {
        return new self(null, $userId, $tokenHash, $now->modify("+{$ttlMinutes} minutes"), null);
    }

    public static function fromPersistence(
        int $id,
        int $userId,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        ?DateTimeImmutable $usedAt,
    ): self {
        return new self($id, $userId, $tokenHash, $expiresAt, $usedAt);
    }

    public function isUsableAt(DateTimeImmutable $now): bool
    {
        return $this->usedAt === null && $this->expiresAt > $now;
    }

    public function consume(DateTimeImmutable $now): void
    {
        $this->usedAt = $now;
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

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function usedAt(): ?DateTimeImmutable
    {
        return $this->usedAt;
    }
}
