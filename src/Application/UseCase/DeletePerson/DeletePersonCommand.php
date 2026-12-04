<?php

namespace UserManagement\Application\UseCase\DeletePerson;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para eliminar una persona.
 *
 * @immutable
 */
final readonly class DeletePersonCommand
{
    public function __construct(
        public Actor $actor,
        public int $personId,
        public ClientContext $client,
    ) {}
}
