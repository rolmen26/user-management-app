<?php

namespace UserManagement\Shared\Domain\Exception;

/**
 * Error de validación asociado a un campo (HTTP 422).
 */
class ValidationError extends DomainError
{
    public function __construct(
        private readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    public function field(): string
    {
        return $this->field;
    }

    public function errorCode(): string
    {
        return 'VALIDATION_ERROR';
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['fields' => [$this->field => [$this->getMessage()]]];
    }
}
