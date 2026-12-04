<?php

namespace UserManagement\Application\UseCase\UpdatePerson;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Cambios a aplicar a una persona.
 *
 * @immutable
 */
final readonly class UpdatePersonCommand
{
    /**
     * @param  array{names?: string, last_names?: string, birth_date?: string|null, identification?: string}  $changes
     */
    public function __construct(
        public Actor $actor,
        public int $personId,
        public array $changes,
        public ClientContext $client,
    ) {}
}
