<?php

namespace UserManagement\Shared\Domain\Interfaces;

/**
 * Ejecuta operaciones dentro de una transacción.
 */
interface TransactionManager
{
    /**
     * Ejecuta el callback dentro de una transacción y devuelve su resultado.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed;
}
