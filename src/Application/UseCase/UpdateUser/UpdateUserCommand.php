<?php

namespace UserManagement\Application\UseCase\UpdateUser;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Cambios a aplicar a un usuario.
 *
 * @immutable
 */
final readonly class UpdateUserCommand
{
    /**
     * @param array{names?: string, last_names?: string, birth_date?: string|null, identification?: string,
     *              username?: string, status?: string, password?: string, current_password?: string} $changes
     */
    public function __construct(
        public Actor $actor,
        public int $userId,
        public array $changes,
        public ClientContext $client,
    ) {}
}
