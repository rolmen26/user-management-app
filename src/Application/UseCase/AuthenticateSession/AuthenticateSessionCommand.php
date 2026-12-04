<?php

namespace UserManagement\Application\UseCase\AuthenticateSession;

use SensitiveParameter;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para validar el token de una solicitud.
 *
 * @immutable
 */
final readonly class AuthenticateSessionCommand
{
    public function __construct(
        #[SensitiveParameter] public string $token,
        public ClientContext $client,
    ) {}
}
