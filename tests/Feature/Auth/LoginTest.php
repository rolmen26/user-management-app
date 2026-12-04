<?php

namespace Tests\Feature\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Feature\ApiTestCase;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\User\UserStatus;

/**
 * Pruebas de inicio de sesión, bloqueo y sesiones.
 */
class LoginTest extends ApiTestCase
{
    public function test_logs_in_with_email_or_username(): void
    {
        $user = $this->commonUser();

        $token = $this->login(strtoupper($user->email))
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at']])
            ->json('data.token');

        // Cierra la sesión para iniciar otra con el usuario.
        $this->postJson(self::API.'/auth/logout', [], $this->bearer($token))->assertNoContent();
        $this->login(strtolower($user->username))->assertOk();
    }

    public function test_unknown_account_and_wrong_password_get_the_same_answer(): void
    {
        $user = $this->commonUser();

        $unknown = $this->login('noexiste@mail.com', 'Cualquiera#1')->assertUnauthorized();
        $wrong = $this->login($user->username, 'Incorrecta#1')->assertUnauthorized();

        $this->assertSame($unknown->json(), $wrong->json());
        $this->assertSame('INVALID_CREDENTIALS', $wrong->json('error.code'));
    }

    public function test_only_one_active_session_per_user(): void
    {
        $user = $this->commonUser();

        $this->login($user->username)->assertOk();
        $this->login($user->email)
            ->assertConflict()
            ->assertJsonPath('error.code', 'ACTIVE_SESSION_EXISTS');

        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => AuthEventType::LOGIN_REJECTED_ACTIVE_SESSION->value]);
    }

    public function test_an_expired_session_does_not_block_a_new_login(): void
    {
        $user = $this->commonUser();
        $this->login($user->username)->assertOk();

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinutes(31));

        $this->login($user->username)->assertOk();
        $this->assertDatabaseHas('user_sessions', ['user_id' => $user->id, 'end_reason' => 'EXPIRED']);
    }

    public function test_blocks_the_account_on_the_third_consecutive_failure(): void
    {
        $user = $this->commonUser();

        foreach (range(1, 3) as $_) {
            $this->login($user->username, 'Incorrecta#1')->assertUnauthorized();
        }

        $this->assertSame(UserStatus::BLOCKED, $user->refresh()->status);
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => AuthEventType::ACCOUNT_LOCKED->value]);
        $this->assertSame(3, $this->failedEventsFor($user->id));

        // El bloqueo solo se revela con la contraseña correcta (antienumeración).
        $this->login($user->username, 'Incorrecta#1')->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
        $this->login($user->username)->assertStatus(423)->assertJsonPath('error.code', 'ACCOUNT_LOCKED');
    }

    public function test_a_successful_login_resets_the_consecutive_counter(): void
    {
        $user = $this->commonUser();

        $this->login($user->username, 'Incorrecta#1');
        $this->login($user->username, 'Incorrecta#1');
        $this->login($user->username)->assertOk();

        $this->assertSame(0, $user->refresh()->failed_attempts);
        $this->assertSame(UserStatus::ACTIVE, $user->status);
    }

    public function test_admin_unblocks_an_account(): void
    {
        $user = $this->commonUser(['status' => UserStatus::BLOCKED, 'failed_attempts' => 3]);

        $this->asUser($this->admin())
            ->postJson(self::API."/users/{$user->id}/unblock")
            ->assertOk();

        $this->login($user->username)->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'USER_UNBLOCKED', 'target_id' => $user->id]);
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        $user = $this->commonUser(['status' => UserStatus::INACTIVE]);

        $this->login($user->username)->assertForbidden()->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = $this->commonUser();
        $headers = $this->bearer($this->tokenFor($user));

        $this->postJson(self::API.'/auth/logout', [], $headers)->assertNoContent();

        $this->getJson(self::API.'/me', $headers)->assertUnauthorized()->assertJsonPath('error.code', 'SESSION_REVOKED');
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => AuthEventType::LOGOUT->value]);
    }

    public function test_requests_with_an_expired_session_are_rejected(): void
    {
        $user = $this->commonUser();
        $headers = $this->bearer($this->tokenFor($user));

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinutes(31));

        $this->getJson(self::API.'/me', $headers)->assertUnauthorized()->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->assertDatabaseHas('auth_events', ['user_id' => $user->id, 'event' => AuthEventType::SESSION_EXPIRED->value]);
    }

    public function test_activity_keeps_the_session_alive(): void
    {
        $user = $this->commonUser();
        $headers = $this->bearer($this->tokenFor($user));

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinutes(20));
        $this->getJson(self::API.'/me', $headers)->assertOk();

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinutes(20));
        $this->getJson(self::API.'/me', $headers)->assertOk();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function failedEventsFor(int $userId): int
    {
        return DB::table('auth_events')->where('user_id', $userId)->where('event', AuthEventType::LOGIN_FAILED->value)->count();
    }
}
