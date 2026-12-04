<?php

namespace UserManagement\Application\UseCase\Login;

use SensitiveParameter;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Credenciales para iniciar sesión.
 *
 * @immutable
 */
final readonly class LoginCommand
{
    public function __construct(
        public string $identifier,
        #[SensitiveParameter] public string $password,
        public ClientContext $client,
    ) {}
}
