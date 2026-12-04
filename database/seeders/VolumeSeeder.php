<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Genera datos de volumen (50.000 usuarios) para analizar planes de ejecución.
 */
class VolumeSeeder extends Seeder
{
    private const USERS = 50000;

    public function run(): void
    {
        $hash = Hash::make('Usuario#2026');

        DB::transaction(function () use ($hash): void {
            DB::statement(<<<'SQL'
                INSERT INTO persons (names, last_names, identification, created_at, updated_at)
                SELECT 'Nombre' || chr(65 + (g % 26)) || ' Volumen',
                       'Apellido' || chr(65 + (g % 23)) || ' Carga',
                       ident,
                       now() - (g || ' minutes')::interval,
                       now()
                  FROM (SELECT g, (2135790000 + g * 37)::text AS ident FROM generate_series(1, ? * 2) AS g) AS s
                 -- Respeta la regla de negocio: sin cuatro dígitos iguales seguidos.
                 WHERE ident !~ '([0-9])\1{3}'
                 LIMIT ?
                ON CONFLICT (identification) DO NOTHING
            SQL, [self::USERS, self::USERS]);

            DB::statement(<<<'SQL'
                INSERT INTO users (person_id, username, email, password, status, failed_attempts, created_at, updated_at)
                SELECT p.id,
                       'Vol' || p.id || 'X',
                       'vol' || p.id || '@mail.com',
                       ?,
                       (ARRAY['ACTIVE', 'ACTIVE', 'ACTIVE', 'INACTIVE', 'BLOCKED'])[1 + (p.id % 5)],
                       0,
                       p.created_at,
                       now()
                  FROM persons p
                 WHERE p.names LIKE 'Nombre%' AND NOT EXISTS (SELECT 1 FROM users u WHERE u.person_id = p.id)
            SQL, [$hash]);

            DB::statement(<<<'SQL'
                INSERT INTO role_user (role_id, user_id)
                SELECT (SELECT id FROM roles WHERE name = 'USER'), u.id
                  FROM users u
                 WHERE u.username LIKE 'Vol%' AND NOT EXISTS (SELECT 1 FROM role_user ru WHERE ru.user_id = u.id)
            SQL);

            // ~4 eventos de autenticación por usuario en los últimos 30 días.
            DB::statement(<<<'SQL'
                INSERT INTO auth_events (user_id, identifier, event, successful, ip_address, occurred_at)
                SELECT u.id, u.username,
                       CASE WHEN g % 3 = 0 THEN 'LOGIN_FAILED' ELSE 'LOGIN_SUCCESS' END,
                       g % 3 <> 0,
                       '10.0.0.' || (g % 250),
                       now() - ((u.id * g) % 43200 || ' minutes')::interval
                  FROM users u
                 CROSS JOIN generate_series(1, 4) AS g
                 WHERE u.username LIKE 'Vol%'
            SQL);

            // ~3 sesiones cerradas por usuario.
            DB::statement(<<<'SQL'
                INSERT INTO user_sessions (user_id, token_hash, ip_address, started_at, last_activity_at, expires_at, ended_at, end_reason)
                SELECT u.id,
                       encode(sha256((u.id || '-' || g || '-' || random())::bytea), 'hex'),
                       '10.0.0.' || (g % 250),
                       now() - ((u.id * g) % 43200 || ' minutes')::interval,
                       now() - ((u.id * g) % 43200 || ' minutes')::interval,
                       now() - ((u.id * g) % 43200 - 30 || ' minutes')::interval,
                       now() - ((u.id * g) % 43200 - 20 || ' minutes')::interval,
                       'LOGOUT'
                  FROM users u
                 CROSS JOIN generate_series(1, 3) AS g
                 WHERE u.username LIKE 'Vol%'
            SQL);
        });

        DB::statement('ANALYZE');
    }
}
