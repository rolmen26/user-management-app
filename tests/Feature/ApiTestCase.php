<?php

namespace Tests\Feature;

use Database\Factories\UserModelFactory;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * Base de las pruebas de API contra PostgreSQL.
 */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected const API = '/api/v1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, MenuSeeder::class]);
    }

    protected function admin(array $attributes = []): UserModel
    {
        return UserModel::factory()->admin()->create($attributes);
    }

    protected function commonUser(array $attributes = []): UserModel
    {
        return UserModel::factory()->create($attributes);
    }

    protected function login(string $identifier, string $password = UserModelFactory::PASSWORD): TestResponse
    {
        return $this->postJson(self::API.'/auth/login', ['identifier' => $identifier, 'password' => $password]);
    }

    protected function tokenFor(UserModel $user): string
    {
        return $this->login($user->username)->assertOk()->json('data.token');
    }

    /**
     * @return array<string, string>
     */
    protected function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    protected function asUser(UserModel $user): static
    {
        return $this->withHeaders($this->bearer($this->tokenFor($user)));
    }
}
