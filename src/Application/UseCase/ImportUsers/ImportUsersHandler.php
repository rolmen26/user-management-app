<?php

namespace UserManagement\Application\UseCase\ImportUsers;

use UserManagement\Application\Support\DateInput;
use UserManagement\Application\UseCase\CreateUser\CreateUserCommand;
use UserManagement\Application\UseCase\CreateUser\CreateUserHandler;
use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\IdentificationAlreadyRegistered;
use UserManagement\Domain\Exception\PersonAlreadyHasAccount;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Person\Person;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Shared\Domain\Exception\DomainError;
use UserManagement\Shared\Domain\Exception\ValidationError;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Importa usuarios fila por fila y devuelve el resultado de cada una.
 */
final readonly class ImportUsersHandler
{
    public const STATUS_CREATED = 'created';

    public const STATUS_SKIPPED = 'skipped_duplicate';

    public const STATUS_ERROR = 'error';

    public function __construct(
        private CreateUserHandler $createUser,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private Clock $clock,
    ) {}

    /**
     * @return array{summary: array<string, int>, rows: list<array<string, mixed>>}
     */
    public function __invoke(ImportUsersCommand $command): array
    {
        $this->policy->ensureIsAdmin($command->actor);

        $results = [];

        foreach ($command->rows as $line => $row) {
            $results[] = ['line' => $line, 'identification' => $row['identification'] ?? null, ...$this->importRow($command, $row)];
        }

        $summary = [
            'total' => count($results),
            'created' => $this->count($results, self::STATUS_CREATED),
            'skipped_duplicate' => $this->count($results, self::STATUS_SKIPPED),
            'errors' => $this->count($results, self::STATUS_ERROR),
        ];

        $this->audit->log($command->actor->userId, AuditAction::USERS_IMPORTED, 'user', null, AuditChanges::of($summary), $command->client);

        return ['summary' => $summary, 'rows' => $results];
    }

    /**
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    private function importRow(ImportUsersCommand $command, array $row): array
    {
        $errors = $this->validate($row);

        if ($errors !== []) {
            return ['status' => self::STATUS_ERROR, 'errors' => $errors];
        }

        try {
            $userId = ($this->createUser)(new CreateUserCommand(
                actor: $command->actor,
                names: (string) $row['names'],
                lastNames: (string) $row['last_names'],
                identification: (string) $row['identification'],
                birthDate: $row['birth_date'] ?? null,
                username: (string) $row['username'],
                password: $this->randomPassword(),
                client: $command->client,
            ));

            return ['status' => self::STATUS_CREATED, 'user_id' => $userId];
        } catch (PersonAlreadyHasAccount|IdentificationAlreadyRegistered $e) {
            return ['status' => self::STATUS_SKIPPED, 'message' => $e->getMessage()];
        } catch (ValidationError $e) {
            return ['status' => self::STATUS_ERROR, 'errors' => [$e->field() => [$e->getMessage()]]];
        } catch (DomainError $e) {
            return ['status' => self::STATUS_ERROR, 'errors' => ['row' => [$e->getMessage()]]];
        }
    }

    /**
     * Valida la fila y devuelve sus errores por campo.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, list<string>>
     */
    private function validate(array $row): array
    {
        $checks = [
            'names' => fn (string $v) => PersonName::fromString($v, 'names'),
            'last_names' => fn (string $v) => PersonName::fromString($v, 'last_names'),
            'identification' => fn (string $v) => Identification::fromString($v),
            'username' => fn (string $v) => Username::fromString($v),
        ];

        $errors = [];

        foreach ($checks as $field => $check) {
            $value = trim((string) ($row[$field] ?? ''));

            if ($value === '') {
                $errors[$field] = ['Este campo es obligatorio.'];

                continue;
            }

            try {
                $check($value);
            } catch (ValidationError $e) {
                $errors[$field] = [$e->getMessage()];
            }
        }

        try {
            Person::ensureValidBirthDate(DateInput::parse($row['birth_date'] ?? null, 'birth_date'), $this->clock->now());
        } catch (ValidationError $e) {
            $errors['birth_date'] = [$e->getMessage()];
        }

        return $errors;
    }

    /**
     * Genera una contraseña aleatoria que cumple la política.
     */
    private function randomPassword(): string
    {
        return 'Imp#'.bin2hex(random_bytes(12)).'Z';
    }

    /**
     * @param  list<array<string, mixed>>  $results
     */
    private function count(array $results, string $status): int
    {
        return count(array_filter($results, fn (array $r) => $r['status'] === $status));
    }
}
