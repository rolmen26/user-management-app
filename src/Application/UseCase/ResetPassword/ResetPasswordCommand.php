<?php

namespace UserManagement\Application\UseCase\ResetPassword;

use SensitiveParameter;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Token y nueva contraseña para restablecerla.
 *
 * @immutable
 */
final readonly class ResetPasswordCommand
{
    public function __construct(
        #[SensitiveParameter] public string $token,
        #[SensitiveParameter] public string $password,
        public ClientContext $client,
    ) {}
}
