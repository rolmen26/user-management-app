<?php

namespace UserManagement\Infrastructure\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Valida un campo usando un Value Object del dominio.
 */
final readonly class ValueObjectRule implements ValidationRule
{
    /**
     * @param  Closure(string): mixed  $factory  Construye el Value Object o lanza ValidationError.
     */
    public function __construct(
        private Closure $factory,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('El valor debe ser texto.');

            return;
        }

        try {
            ($this->factory)($value);
        } catch (ValidationError $e) {
            $fail($e->getMessage());
        }
    }
}
