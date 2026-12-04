<?php

namespace UserManagement\Domain\Audit;

/**
 * Cambios a auditar, sin datos sensibles.
 */
final readonly class AuditChanges
{
    public const REDACTED = '[REDACTED]';

    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'current_password',
        'password_confirmation',
        'token',
        'token_hash',
    ];

    /**
     * @param  array<string, mixed>  $values
     */
    private function __construct(
        public array $values,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public static function of(array $values): self
    {
        return new self(self::redact($values));
    }

    /**
     * Solo las claves que cambiaron, con su valor anterior y nuevo.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function diff(array $before, array $after): self
    {
        $changes = [];

        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) !== $value) {
                $changes[$key] = ['from' => $before[$key] ?? null, 'to' => $value];
            }
        }

        return new self(self::redact($changes));
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::SENSITIVE_KEYS, true)) {
                $values[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $values[$key] = self::redact($value);
            }
        }

        return $values;
    }
}
