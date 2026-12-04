<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use UserManagement\Domain\User\RoleName;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleOptionModel;

/**
 * Crea las opciones de menú y las asigna a cada rol.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            ['name' => 'Bienvenida', 'path' => '/welcome', 'icon' => 'home', 'sort_order' => 10, 'roles' => [RoleName::ADMIN, RoleName::USER]],
            ['name' => 'Dashboard', 'path' => '/dashboard', 'icon' => 'chart', 'sort_order' => 20, 'roles' => [RoleName::ADMIN]],
            ['name' => 'Usuarios', 'path' => '/users', 'icon' => 'users', 'sort_order' => 30, 'roles' => [RoleName::ADMIN]],
            ['name' => 'Carga masiva', 'path' => '/users/import', 'icon' => 'upload', 'sort_order' => 40, 'roles' => [RoleName::ADMIN]],
            ['name' => 'Mi perfil', 'path' => '/profile', 'icon' => 'user', 'sort_order' => 50, 'roles' => [RoleName::ADMIN, RoleName::USER]],
        ];

        foreach ($options as $data) {
            $option = RoleOptionModel::query()->updateOrCreate(
                ['path' => $data['path']],
                ['name' => $data['name'], 'icon' => $data['icon'], 'sort_order' => $data['sort_order']],
            );

            foreach ($data['roles'] as $roleName) {
                RoleModel::query()->where('name', $roleName->value)->firstOrFail()->options()->syncWithoutDetaching([$option->id]);
            }
        }
    }
}
