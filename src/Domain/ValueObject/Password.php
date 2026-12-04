<?php

namespace UserManagement\Domain\ValueObject;

use SensitiveParameter;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Contraseña que cumple la política de seguridad.
 */
final readonly class Password
{
    public const FIELD = 'password';

    private function __construct(
        #[SensitiveParameter] public string $value,
    ) {}

    /**
     * @throws ValidationError
     */
    public static function fromString(#[SensitiveParameter] string $value, string $field = self::FIELD): self
    {
        $isValid = mb_strlen($value) >= 8
            && preg_match('/\s/u', $value) !== 1
            && preg_match('/[A-Z]/', $value) === 1
            && preg_match('/[^A-Za-z0-9]/', $value) === 1;

        if (! $isValid) {
            throw new ValidationError(
                $field,
                'La contraseña debe tener mínimo 8 caracteres, una mayúscula, un signo y no contener espacios.',
            );
        }

        return new self($value);
    }

    /**
     * Oculta la contraseña en volcados.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '********'];
    }
}
