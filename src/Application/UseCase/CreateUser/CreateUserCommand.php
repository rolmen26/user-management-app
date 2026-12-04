<?php

namespace UserManagement\Application\UseCase\CreateUser;

use SensitiveParameter;
use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Datos para crear un usuario y su persona.
 *
 * @immutable
 */
final readonly class CreateUserCommand
{
    public function __construct(
        public Actor $actor,
        public string $names,
        public string $lastNames,
        public string $identification,
        public ?string $birthDate,
        public string $username,
        #[SensitiveParameter] public string $password,
        public ClientContext $client,
    ) {}
}
