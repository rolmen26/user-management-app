<?php

namespace UserManagement\Application\DTO;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Resultado de un login exitoso: token de acceso y su vencimiento.
 */
final readonly class AuthenticatedSession
{
    public function __construct(
        public string $token,
        public DateTimeImmutable $expiresAt,
        public int $userId,
    ) {}

    /**
     * @return array{token: string, token_type: string, expires_at: string}
     */
    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'token_type' => 'Bearer',
            'expires_at' => $this->expiresAt->format(DateTimeInterface::ATOM),
        ];
    }
}
