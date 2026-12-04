<?php

namespace UserManagement\Application\UseCase\UpdateUser;

use UserManagement\Application\Service\PersonWriter;
use UserManagement\Domain\Audit\AuditAction;
use UserManagement\Domain\Audit\AuditChanges;
use UserManagement\Domain\Exception\CurrentPasswordMismatch;
use UserManagement\Domain\Exception\PersonNotFound;
use UserManagement\Domain\Exception\UsernameAlreadyTaken;
use UserManagement\Domain\Exception\UserNotFound;
use UserManagement\Domain\Interfaces\AuditLogger;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Person\Person;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\User\User;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Domain\ValueObject\Password;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Shared\Domain\Exception\ValidationError;
use UserManagement\Shared\Domain\Interfaces\Clock;
use UserManagement\Shared\Domain\Interfaces\TransactionManager;

/**
 * Edita los datos de un usuario y de su persona.
 */
final readonly class UpdateUserHandler
{
    public function __construct(
        private UserRepository $users,
        private PersonRepository $persons,
        private SessionRepository $sessions,
        private PasswordHasher $hasher,
        private UserAccessPolicy $policy,
        private AuditLogger $audit,
        private TransactionManager $transaction,
        private Clock $clock,
        private PersonWriter $personWriter,
    ) {}

    public function __invoke(UpdateUserCommand $command): void
    {
        $changes = $command->changes;
        $requestedFields = array_keys(array_diff_key($changes, ['current_password' => true]));

        $this->transaction->run(function () use ($command, $changes, $requestedFields): void {
            $user = $this->users->lockById($command->userId) ?? throw new UserNotFound;
            $this->policy->ensureCanEdit($command->actor, $user, $requestedFields);

            $person = $this->persons->findById($user->personId()) ?? throw new PersonNotFound;
            $before = $this->snapshot($user, $person);

            $person = $this->personWriter->update($person, array_intersect_key($changes, array_flip(PersonWriter::FIELDS)));
            $this->applyAccountChanges($user, $changes, $command);
            $this->users->save($user);

            $this->auditChanges($command, $user, $before, $this->snapshot($user, $person), isset($changes['password']));
        });
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function applyAccountChanges(User $user, array $changes, UpdateUserCommand $command): void
    {
        if (isset($changes['username'])) {
            $username = Username::fromString($changes['username']);

            if (! $username->equals($user->username())) {
                if ($this->users->usernameExists($username, $user->id())) {
                    throw new UsernameAlreadyTaken;
                }

                $user->changeUsername($username);
            }
        }

        if (isset($changes['status'])) {
            $status = UserStatus::tryFrom($changes['status'])
                ?? throw new ValidationError('status', 'El estado no es válido.');

            $user->changeStatus($status);

            if ($status === UserStatus::INACTIVE) {
                $this->sessions->endAllForUser((int) $user->id(), SessionEndReason::REVOKED, $this->clock->now());
            }
        }

        if (isset($changes['password'])) {
            $password = Password::fromString($changes['password']);

            if (! $this->hasher->verify($changes['current_password'] ?? '', $user->passwordHash())) {
                throw new CurrentPasswordMismatch;
            }

            $user->changePassword($this->hasher->hash($password->value));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user, Person $person): array
    {
        return [
            ...$this->personWriter->snapshot($person),
            'username' => $user->username()->value,
            'status' => $user->status()->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function auditChanges(UpdateUserCommand $command, User $user, array $before, array $after, bool $passwordChanged): void
    {
        $diff = AuditChanges::diff($before, $after);

        if (! $diff->isEmpty()) {
            $action = $before['status'] !== $after['status'] ? AuditAction::USER_STATUS_CHANGED : AuditAction::USER_UPDATED;
            $this->audit->log($command->actor->userId, $action, 'user', $user->id(), $diff, $command->client);
        }

        if ($passwordChanged) {
            // Se registra el hecho, nunca el valor.
            $this->audit->log($command->actor->userId, AuditAction::USER_PASSWORD_CHANGED, 'user', $user->id(), AuditChanges::of([]), $command->client);
        }
    }
}
