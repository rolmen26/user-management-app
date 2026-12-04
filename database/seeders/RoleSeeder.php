<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use UserManagement\Domain\User\RoleName;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleModel;

/**
 * Crea los roles ADMIN y USER.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            RoleName::ADMIN->value => 'Administrador: gestiona usuarios comunes',
            RoleName::USER->value => 'Usuario común',
        ];

        foreach ($roles as $name => $description) {
            RoleModel::query()->updateOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
