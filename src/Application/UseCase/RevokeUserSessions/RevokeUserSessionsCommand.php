<?php

namespace UserManagement\Application\UseCase\RevokeUserSessions;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para cerrar las sesiones de un usuario.
 *
 * @immutable
 */
final readonly class RevokeUserSessionsCommand
{
    public function __construct(
        public Actor $actor,
        public int $userId,
        public ClientContext $client,
    ) {}
}
