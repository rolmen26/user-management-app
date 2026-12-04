<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * Genera usuarios de prueba con rol USER o ADMIN.
 *
 * @extends Factory<UserModel>
 */
class UserModelFactory extends Factory
{
    public const PASSWORD = 'Secreta#2026';

    protected $model = UserModel::class;

    public function definition(): array
    {
        $suffix = $this->faker->unique()->numberBetween(1000, 999999);

        return [
            'person_id' => PersonModel::factory(),
            'username' => 'Usuario'.$suffix,
            'email' => 'usuario'.$suffix.'@mail.com',
            'password' => Hash::make(self::PASSWORD),
            'status' => UserStatus::ACTIVE,
            'failed_attempts' => 0,
        ];
    }

    public function admin(): static
    {
        // Reemplaza el rol USER asignado por defecto.
        return $this->afterCreating(fn (UserModel $user) => $this->assignRole($user, RoleName::ADMIN));
    }

    public function blocked(): static
    {
        return $this->state(fn () => ['status' => UserStatus::BLOCKED, 'failed_attempts' => 3]);
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (UserModel $user) => $this->assignRole($user, RoleName::USER));
    }

    private function assignRole(UserModel $user, RoleName $role): void
    {
        $user->roles()->sync([RoleModel::query()->firstOrCreate(['name' => $role->value])->id]);
    }
}
