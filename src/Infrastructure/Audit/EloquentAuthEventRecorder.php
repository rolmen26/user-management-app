<?php

namespace UserManagement\Infrastructure\Audit;

use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\ValueObject\ClientContext;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\AuthEventModel;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Guarda los eventos de autenticación en auth_events.
 */
final readonly class EloquentAuthEventRecorder implements AuthEventRecorder
{
    public function __construct(
        private Clock $clock,
    ) {}

    public function record(
        AuthEventType $type,
        ?int $userId,
        ?string $identifier,
        bool $successful,
        ClientContext $client,
    ): void {
        AuthEventModel::query()->create([
            'user_id' => $userId,
            'identifier' => $identifier !== null ? mb_substr($identifier, 0, 120) : null,
            'event' => $type->value,
            'successful' => $successful,
            'ip_address' => $client->ipAddress,
            'user_agent' => $client->userAgent !== null ? mb_substr($client->userAgent, 0, 255) : null,
            'occurred_at' => $this->clock->now(),
        ]);
    }
}
