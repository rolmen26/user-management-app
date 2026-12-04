<?php

namespace UserManagement\Application\UseCase\DeleteUser;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para eliminar un usuario.
 *
 * @immutable
 */
final readonly class DeleteUserCommand
{
    public function __construct(
        public Actor $actor,
        public int $userId,
        public ClientContext $client,
    ) {}
}
