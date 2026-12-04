<?php

namespace UserManagement\Application\UseCase\CreatePerson;

use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para registrar una persona.
 *
 * @immutable
 */
final readonly class CreatePersonCommand
{
    public function __construct(
        public Actor $actor,
        public string $names,
        public string $lastNames,
        public string $identification,
        public ?string $birthDate,
        public ClientContext $client,
    ) {}
}
