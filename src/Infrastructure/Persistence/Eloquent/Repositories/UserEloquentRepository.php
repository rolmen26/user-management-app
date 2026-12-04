<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Database\Eloquent\Builder;
use UserManagement\Domain\Exception\EmailGenerationFailed;
use UserManagement\Domain\Exception\PersonAlreadyHasAccount;
use UserManagement\Domain\Exception\UsernameAlreadyTaken;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\User;
use UserManagement\Domain\ValueObject\EmailAddress;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * Repositorio de usuarios con Eloquent.
 */
final class UserEloquentRepository implements UserRepository
{
    use TranslatesUniqueViolations;

    public function findById(int $id): ?User
    {
        $model = UserModel::query()->with('roles')->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function lockById(int $id): ?User
    {
        return $this->firstLocked(UserModel::query()->whereKey($id));
    }

    public function lockByLogin(string $identifier): ?User
    {
        $login = mb_strtolower(trim($identifier));

        // Busca por correo o por usuario sin distinguir mayúsculas.
        $query = UserModel::query()->where(function (Builder $query) use ($login): void {
            $query->where('email', $login)
                ->orWhereRaw('lower(username) = ?', [$login]);
        });

        return $this->firstLocked($query);
    }

    public function findByEmail(EmailAddress $email): ?User
    {
        $model = UserModel::query()->with('roles')->where('email', $email->value)->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function usernameExists(Username $username, ?int $exceptUserId = null): bool
    {
        return UserModel::withTrashed()
            ->whereRaw('lower(username) = ?', [mb_strtolower($username->value)])
            ->when($exceptUserId !== null, fn (Builder $q) => $q->whereKeyNot($exceptUserId))
            ->exists();
    }

    public function personHasAccount(int $personId): bool
    {
        return UserModel::withTrashed()->where('person_id', $personId)->exists();
    }

    public function findByPersonId(int $personId): ?User
    {
        $model = UserModel::query()->with('roles')->where('person_id', $personId)->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function save(User $user): User
    {
        return $this->translatingUniqueViolations(
            fn (): User => $user->id() === null ? $this->insert($user) : $this->update($user),
            [
                'users_username_unique' => fn () => new UsernameAlreadyTaken,
                'users_email_unique' => fn () => new EmailGenerationFailed,
                'users_person_id_unique' => fn () => new PersonAlreadyHasAccount,
            ],
        );
    }

    public function delete(int $id): void
    {
        UserModel::query()->whereKey($id)->delete();
    }

    private function insert(User $user): User
    {
        $model = UserModel::query()->create([
            'person_id' => $user->personId(),
            ...$this->attributes($user),
            'email' => $user->email()->value,
        ]);

        $roleIds = RoleModel::query()
            ->whereIn('name', array_map(fn (RoleName $role) => $role->value, $user->roles()))
            ->pluck('id');

        $model->roles()->sync($roleIds);

        return $this->toDomain($model->load('roles'));
    }

    private function update(User $user): User
    {
        $model = UserModel::query()->with('roles')->findOrFail($user->id());
        $model->fill($this->attributes($user))->save();

        return $this->toDomain($model);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(User $user): array
    {
        return [
            'username' => $user->username()->value,
            'password' => $user->passwordHash(),
            'status' => $user->status(),
            'failed_attempts' => $user->failedAttempts(),
            'last_login_at' => $user->lastLoginAt(),
        ];
    }

    /**
     * Obtiene el primer resultado bloqueando su fila.
     *
     * @param  Builder<UserModel>  $query
     */
    private function firstLocked(Builder $query): ?User
    {
        $model = $query->lockForUpdate()->first();

        return $model ? $this->toDomain($model->load('roles')) : null;
    }

    private function toDomain(UserModel $model): User
    {
        return User::fromPersistence(
            id: $model->id,
            personId: $model->person_id,
            username: Username::fromString($model->username),
            email: EmailAddress::fromString($model->email),
            passwordHash: $model->password,
            status: $model->status,
            failedAttempts: $model->failed_attempts,
            roles: $model->roles->map(fn (RoleModel $role) => RoleName::from($role->name))->values()->all(),
            lastLoginAt: $model->last_login_at,
        );
    }
}
