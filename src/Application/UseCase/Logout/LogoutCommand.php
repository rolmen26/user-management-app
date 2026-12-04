<?php

namespace UserManagement\Application\UseCase\Logout;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para cerrar la sesión actual.
 *
 * @immutable
 */
final readonly class LogoutCommand
{
    public function __construct(
        public Actor $actor,
        public ClientContext $client,
    ) {}
}
