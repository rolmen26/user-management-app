<?php

namespace UserManagement\Domain\ValueObject;

/**
 * IP y agente de la solicitud.
 */
final readonly class ClientContext
{
    public function __construct(
        public ?string $ipAddress = null,
        public ?string $userAgent = null,
    ) {}

    public static function unknown(): self
    {
        return new self;
    }
}
