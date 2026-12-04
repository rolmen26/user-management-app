<?php

namespace Tests\Feature\Integration;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\ApiTestCase;
use UserManagement\Domain\Exception\ActiveSessionExists;
use UserManagement\Domain\Session\SessionLifetime;
use UserManagement\Domain\Session\UserSession;
use UserManagement\Domain\ValueObject\ClientContext;
use UserManagement\Infrastructure\Persistence\Eloquent\Repositories\SessionEloquentRepository;

/**
 * Pruebas de las garantías de concurrencia en la BD.
 */
class ConcurrencyGuaranteesTest extends ApiTestCase
{
    private const LOCAL_PART = 'zconcurrencia';

    private Connection $a;

    private Connection $b;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.pgsql_a' => config('database.connections.pgsql'),
            'database.connections.pgsql_b' => config('database.connections.pgsql'),
        ]);

        $this->a = DB::connection('pgsql_a');
        $this->b = DB::connection('pgsql_b');
    }

    public function test_concurrent_email_generation_is_serialized_and_gets_a_suffix(): void
    {
        try {
            // A genera el correo y aún no confirma: mantiene el advisory lock.
            $this->a->beginTransaction();
            $emailA = $this->nextEmail($this->a);
            $this->insertUser($this->a, $emailA, '1203574911', 'Concurrente01');

            // B intenta generar el mismo correo: debe esperar el lock de A.
            $this->b->statement("SET lock_timeout = '300ms'");
            $this->b->beginTransaction();

            try {
                $this->nextEmail($this->b);
                $this->fail('B no debió poder generar el correo mientras A tenía el lock.');
            } catch (QueryException $e) {
                $this->assertSame('55P03', $e->getCode(), 'Se esperaba un lock_timeout (55P03).');
            } finally {
                $this->b->rollBack();
            }

            // A confirma: B ya ve el correo de A y obtiene el sufijo siguiente.
            $this->a->commit();

            $this->b->beginTransaction();
            $emailB = $this->nextEmail($this->b);
            $this->b->rollBack();

            $this->assertSame(self::LOCAL_PART.'@mail.com', $emailA);
            $this->assertSame(self::LOCAL_PART.'1@mail.com', $emailB);
        } finally {
            $this->cleanUp();
        }
    }

    public function test_the_database_rejects_a_second_open_session_for_the_same_user(): void
    {
        $user = $this->commonUser();

        DB::table('user_sessions')->insert($this->openSessionRow($user->id, str_repeat('a', 64)));

        $this->expectException(UniqueConstraintViolationException::class);

        DB::transaction(fn () => DB::table('user_sessions')->insert($this->openSessionRow($user->id, str_repeat('b', 64))));
    }

    public function test_the_repository_translates_the_race_into_a_domain_error(): void
    {
        $user = $this->commonUser();
        $repository = new SessionEloquentRepository;
        $lifetime = new SessionLifetime(30, 480, 60);

        $repository->save(UserSession::start($user->id, str_repeat('c', 64), ClientContext::unknown(), $lifetime, now()->toImmutable()));

        $this->expectException(ActiveSessionExists::class);

        DB::transaction(fn () => $repository->save(
            UserSession::start($user->id, str_repeat('d', 64), ClientContext::unknown(), $lifetime, now()->toImmutable()),
        ));
    }

    private function nextEmail(Connection $connection): string
    {
        return $connection->selectOne('SELECT next_available_email(?, ?) AS email', [self::LOCAL_PART, 'mail.com'])->email;
    }

    private function insertUser(Connection $connection, string $email, string $identification, string $username): void
    {
        $personId = $connection->table('persons')->insertGetId([
            'names' => 'Prueba', 'last_names' => 'Concurrencia', 'identification' => $identification,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $connection->table('users')->insert([
            'person_id' => $personId, 'username' => $username, 'email' => $email, 'password' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * Elimina las filas confirmadas por la conexión A.
     */
    private function cleanUp(): void
    {
        foreach ([$this->a, $this->b] as $connection) {
            while ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }

        $this->a->table('users')->where('email', 'like', self::LOCAL_PART.'%')->delete();
        $this->a->table('persons')->where('identification', '1203574911')->delete();
        $this->a->disconnect();
        $this->b->disconnect();
    }

    /**
     * @return array<string, mixed>
     */
    private function openSessionRow(int $userId, string $hash): array
    {
        return [
            'user_id' => $userId, 'token_hash' => $hash,
            'started_at' => now(), 'last_activity_at' => now(), 'expires_at' => now()->addMinutes(30),
        ];
    }
}
