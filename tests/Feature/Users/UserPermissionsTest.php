<?php

namespace Tests\Feature\Users;

use Illuminate\Support\Facades\DB;
use Tests\Feature\ApiTestCase;

/**
 * Pruebas de permisos por rol y propietario.
 */
class UserPermissionsTest extends ApiTestCase
{
    public function test_requests_without_a_token_are_rejected(): void
    {
        $this->getJson(self::API.'/me')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->getJson(self::API.'/users')->assertUnauthorized();
    }

    public function test_common_user_cannot_access_admin_endpoints(): void
    {
        $user = $this->commonUser();
        $other = $this->commonUser();
        $this->asUser($user);

        $this->getJson(self::API.'/users')->assertForbidden();
        $this->getJson(self::API.'/dashboard/metrics')->assertForbidden();
        $this->postJson(self::API."/users/{$other->id}/unblock")->assertForbidden();
        $this->patchJson(self::API."/users/{$other->id}", ['names' => 'Intruso'])->assertForbidden();
        $this->deleteJson(self::API."/users/{$other->id}")->assertForbidden();
    }

    public function test_user_can_view_only_its_own_record(): void
    {
        $user = $this->commonUser();
        $other = $this->commonUser();
        $this->asUser($user);

        $this->getJson(self::API."/users/{$user->id}")->assertOk()->assertJsonPath('data.id', $user->id);
        $this->getJson(self::API."/users/{$other->id}")->assertForbidden();
    }

    public function test_user_edits_only_its_allowed_data(): void
    {
        $user = $this->commonUser();
        $this->asUser($user);

        $this->patchJson(self::API.'/me', ['names' => 'Nombre Nuevo', 'birth_date' => '1991-02-03'])
            ->assertOk()
            ->assertJsonPath('data.person.names', 'Nombre Nuevo');

        $this->patchJson(self::API.'/me', ['username' => 'Otro2026X'])->assertForbidden();
        $this->patchJson(self::API.'/me', ['status' => 'INACTIVE'])->assertForbidden();
        $this->patchJson(self::API.'/me', ['identification' => '0987654321'])->assertForbidden();
    }

    public function test_changing_own_password_requires_the_current_one(): void
    {
        $user = $this->commonUser();
        $this->asUser($user);

        $this->patchJson(self::API.'/me', [
            'password' => 'Nueva#2026', 'password_confirmation' => 'Nueva#2026', 'current_password' => 'Mala#2026',
        ])->assertUnprocessable()->assertJsonPath('error.details.fields.current_password.0', 'La contraseña actual no es correcta.');
    }

    public function test_admin_manages_common_users(): void
    {
        $user = $this->commonUser();
        $this->asUser($this->admin());

        $this->patchJson(self::API."/users/{$user->id}", ['status' => 'INACTIVE', 'username' => 'Renombrado1'])
            ->assertOk()
            ->assertJsonPath('data.status', 'INACTIVE')
            ->assertJsonPath('data.username', 'Renombrado1');

        $this->assertDatabaseHas('audit_logs', ['action' => 'USER_STATUS_CHANGED', 'target_id' => $user->id]);

        $this->deleteJson(self::API."/users/{$user->id}")->assertNoContent();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->getJson(self::API."/users/{$user->id}")->assertNotFound();
    }

    public function test_admin_cannot_modify_other_admins_or_itself(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $this->asUser($admin);

        $this->patchJson(self::API."/users/{$otherAdmin->id}", ['names' => 'Cambio'])->assertForbidden();
        $this->deleteJson(self::API."/users/{$otherAdmin->id}")->assertForbidden();
        $this->postJson(self::API."/users/{$otherAdmin->id}/sessions/revoke")->assertForbidden();
        $this->deleteJson(self::API."/users/{$admin->id}")->assertForbidden();
    }

    public function test_admin_revokes_sessions_of_a_user(): void
    {
        $user = $this->commonUser();
        $userSession = $this->bearer($this->tokenFor($user));
        $adminSession = $this->bearer($this->tokenFor($this->admin()));

        $this->postJson(self::API."/users/{$user->id}/sessions/revoke", [], $adminSession)
            ->assertOk()
            ->assertJsonPath('data.revoked_sessions', 1);

        $this->getJson(self::API.'/me', $userSession)->assertUnauthorized()->assertJsonPath('error.code', 'SESSION_REVOKED');
    }

    public function test_menu_depends_on_the_role(): void
    {
        $userMenu = $this->asUser($this->commonUser())->getJson(self::API.'/me/menu')->assertOk()->json('data.*.path');
        $adminMenu = $this->withHeaders($this->bearer($this->tokenFor($this->admin())))->getJson(self::API.'/me/menu')->json('data.*.path');

        $this->assertSame(['/welcome', '/profile'], $userMenu);
        $this->assertContains('/users', $adminMenu);
        $this->assertContains('/dashboard', $adminMenu);
    }

    public function test_audit_logs_never_contain_secrets(): void
    {
        $this->asUser($this->admin())->postJson(self::API.'/users', [
            'names' => 'Laura Sofía', 'last_names' => 'Rivas Mena', 'identification' => '0923456781',
            'username' => 'LRivas2026', 'password' => 'Clave#2026', 'password_confirmation' => 'Clave#2026',
        ])->assertCreated();

        $this->assertDatabaseMissing('audit_logs', ['changes' => null, 'action' => 'USER_CREATED']);
        $logs = DB::table('audit_logs')->pluck('changes')->implode(' ');
        $this->assertStringNotContainsString('Clave#2026', $logs);
        $this->assertStringNotContainsString('$2y$', $logs);
    }
}
