<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Siembra roles, menú y cuentas de prueba.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Siembra roles, menú y cuentas de prueba (el volumen se siembra aparte).
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            MenuSeeder::class,
            DemoUserSeeder::class,
        ]);
    }
}
