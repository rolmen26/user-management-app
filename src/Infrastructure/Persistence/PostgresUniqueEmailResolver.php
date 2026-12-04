<?php

namespace UserManagement\Infrastructure\Persistence;

use Illuminate\Database\ConnectionInterface;
use UserManagement\Domain\Interfaces\UniqueEmailResolver;
use UserManagement\Domain\ValueObject\EmailAddress;

/**
 * Obtiene un correo libre con la función next_available_email.
 */
final readonly class PostgresUniqueEmailResolver implements UniqueEmailResolver
{
    public function __construct(
        private ConnectionInterface $connection,
        private string $domain,
    ) {}

    public function resolve(string $localPart): EmailAddress
    {
        $row = $this->connection->selectOne('SELECT next_available_email(?, ?) AS email', [$localPart, $this->domain]);

        return EmailAddress::fromString($row->email);
    }
}
