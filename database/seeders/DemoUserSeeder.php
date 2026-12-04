<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use UserManagement\Domain\Interfaces\PasswordHasher;
use UserManagement\Domain\Interfaces\UniqueEmailResolver;
use UserManagement\Domain\Service\EmailLocalPartGenerator;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * Crea las cuentas de prueba documentadas en el README.
 */
class DemoUserSeeder extends Seeder
{
    public const ADMIN_PASSWORD = 'Admin#2026';

    public const USER_PASSWORD = 'Usuario#2026';

    public function run(
        EmailLocalPartGenerator $emailGenerator,
        UniqueEmailResolver $emailResolver,
        PasswordHasher $hasher,
    ): void {
        $users = [
            ['Ana María', 'Torres Vega', '0912345678', '1985-03-14', 'Admin2026', self::ADMIN_PASSWORD, RoleName::ADMIN, UserStatus::ACTIVE],
            ['Luis Fernando', 'Ortega Paz', '0102345678', '1980-07-02', 'Admin2027', self::ADMIN_PASSWORD, RoleName::ADMIN, UserStatus::ACTIVE],
            ['Juan Alberto', 'Piguave Loor', '1203574901', '1990-05-20', 'JPiguave01', self::USER_PASSWORD, RoleName::USER, UserStatus::ACTIVE],
            ['Juana Andrea', 'Piguave Lopez', '1203574902', '1992-11-08', 'JPiguave02', self::USER_PASSWORD, RoleName::USER, UserStatus::ACTIVE],
            ['Carlos Eduardo', 'Mendoza Ruiz', '0923456781', '1995-01-30', 'CMendoza01', self::USER_PASSWORD, RoleName::USER, UserStatus::ACTIVE],
            ['María José', 'Castro Díaz', '1712345678', '1988-09-12', 'MCastro01', self::USER_PASSWORD, RoleName::USER, UserStatus::BLOCKED],
            ['Pedro Pablo', 'Vera Mora', '1309876543', null, 'PVera2024', self::USER_PASSWORD, RoleName::USER, UserStatus::INACTIVE],
        ];

        foreach ($users as [$names, $lastNames, $identification, $birthDate, $username, $password, $role, $status]) {
            if (PersonModel::withTrashed()->where('identification', $identification)->exists()) {
                continue;
            }

            DB::transaction(function () use ($emailGenerator, $emailResolver, $hasher, $names, $lastNames, $identification, $birthDate, $username, $password, $role, $status): void {
                $person = PersonModel::query()->create([
                    'names' => $names,
                    'last_names' => $lastNames,
                    'identification' => $identification,
                    'birth_date' => $birthDate,
                ]);

                $email = $emailResolver->resolve($emailGenerator->generate(
                    PersonName::fromString($names, 'names'),
                    PersonName::fromString($lastNames, 'last_names'),
                ));

                $user = UserModel::query()->create([
                    'person_id' => $person->id,
                    'username' => $username,
                    'email' => $email->value,
                    'password' => $hasher->hash($password),
                    'status' => $status,
                    'failed_attempts' => $status === UserStatus::BLOCKED ? 3 : 0,
                ]);

                $user->roles()->sync([RoleModel::query()->where('name', $role->value)->value('id')]);
            });
        }
    }
}
