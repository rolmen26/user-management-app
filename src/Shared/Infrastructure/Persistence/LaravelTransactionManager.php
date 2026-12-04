<?php

namespace UserManagement\Shared\Infrastructure\Persistence;

use Illuminate\Database\ConnectionInterface;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Ejecuta transacciones con la conexión de Laravel.
 */
final readonly class LaravelTransactionManager implements TransactionManager
{
    private const int DEADLOCK_RETRIES = 3;

    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    /**
     * @throws \Throwable
     */
    public function run(callable $callback): mixed
    {
        return $this->connection->transaction($callback, self::DEADLOCK_RETRIES);
    }
}
