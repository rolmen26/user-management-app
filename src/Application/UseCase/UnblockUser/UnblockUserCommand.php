<?php

namespace UserManagement\Application\UseCase\UnblockUser;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para desbloquear una cuenta.
 *
 * @immutable
 */
final readonly class UnblockUserCommand
{
    public function __construct(
        public Actor $actor,
        public int $userId,
        public ClientContext $client,
    ) {}
}
