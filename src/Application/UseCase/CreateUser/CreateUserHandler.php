<?php

namespace UserManagement\Application\UseCase\CreateUser;

use UserManagement\Application\Service\PersonWriter;
use UserManagement\Application\Support\DateInput;
use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\PersonAlreadyHasAccount;
use UserManagement\Domain\Exception\UsernameAlreadyTaken;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Interfaces\UniqueEmailResolver;
use UserManagement\Domain\Person\Person;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\EmailLocalPartGenerator;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\User;
use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Domain\ValueObject\Password;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Crea un usuario común con su persona y su correo generado.
 */
final readonly class CreateUserHandler
{
    public function __construct(
        private UserRepository $users,
        private PersonRepository $persons,
        private EmailLocalPartGenerator $emailGenerator,
        private UniqueEmailResolver $emailResolver,
        private PasswordHasher $hasher,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private TransactionManager $transaction,
        private PersonWriter $personWriter,
    ) {}

    /**
     * @return int Id del usuario creado.
     */
    public function __invoke(CreateUserCommand $command): int
    {
        $this->policy->ensureIsAdmin($command->actor);

        $names = PersonName::fromString($command->names, 'names');
        $lastNames = PersonName::fromString($command->lastNames, 'last_names');
        $identification = Identification::fromString($command->identification);
        $username = Username::fromString($command->username);
        $password = Password::fromString($command->password);
        // Valida la fecha antes de abrir la transacción.
        DateInput::parse($command->birthDate, 'birth_date');

        return $this->transaction->run(function () use ($command, $names, $lastNames, $identification, $username, $password): int {
            $person = $this->resolvePerson($command, $identification);

            if ($this->users->usernameExists($username)) {
                throw new UsernameAlreadyTaken;
            }

            $email = $this->emailResolver->resolve($this->emailGenerator->generate($names, $lastNames));

            $user = $this->users->save(User::register(
                personId: (int) $person->id(),
                username: $username,
                email: $email,
                passwordHash: $this->hasher->hash($password->value),
                roles: [RoleName::USER],
            ));

            $this->audit->log(
                $command->actor->userId,
                AuditAction::USER_CREATED,
                'user',
                $user->id(),
                AuditChanges::of([
                    'username' => $username->value,
                    'email' => $email->value,
                    'identification' => $identification->value,
                    'person_id' => $person->id(),
                ]),
                $command->client,
            );

            return (int) $user->id();
        });
    }

    /**
     * Obtiene la persona por identificación (bloqueándola) o la crea; falla si ya tiene cuenta.
     */
    private function resolvePerson(CreateUserCommand $command, Identification $identification): Person
    {
        $person = $this->persons->lockByIdentification($identification);

        if ($person === null) {
            return $this->personWriter->register($command->names, $command->lastNames, $command->identification, $command->birthDate);
        }

        if ($this->users->personHasAccount((int) $person->id())) {
            throw new PersonAlreadyHasAccount;
        }

        return $this->personWriter->update($person, [
            'names' => $command->names,
            'last_names' => $command->lastNames,
            'birth_date' => $command->birthDate,
        ]);
    }
}
