<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Repositories;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use UserManagement\Shared\Domain\Exception\DomainError;

/**
 * Convierte violaciones de índices únicos en errores de dominio.
 */
trait TranslatesUniqueViolations
{
    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @param  array<string, Closure(): DomainError>  $constraints  Nombre del índice => error de dominio.
     * @return T
     */
    private function translatingUniqueViolations(Closure $operation, array $constraints): mixed
    {
        try {
            return $operation();
        } catch (UniqueConstraintViolationException $e) {
            foreach ($constraints as $constraint => $error) {
                if (str_contains($e->getMessage(), $constraint)) {
                    throw $error();
                }
            }

            throw $e;
        }
    }
}
