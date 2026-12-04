<?php

namespace Tests\Feature\Persons;

use Illuminate\Testing\TestResponse;
use Tests\Feature\ApiTestCase;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;

/**
 * Pruebas del CRUD de personas.
 */
class PersonsTest extends ApiTestCase
{
    public function test_admin_creates_a_person_without_account(): void
    {
        $this->asUser($this->admin());

        $this->createPerson('0912340001')
            ->assertCreated()
            ->assertJsonPath('data.identification', '0912340001')
            ->assertJsonPath('data.names', 'Gabriela Sofía')
            ->assertJsonPath('data.account', null);

        $this->assertDatabaseHas('audit_logs', ['action' => 'PERSON_CREATED', 'target_type' => 'person']);
    }

    public function test_rejects_duplicated_or_invalid_identification(): void
    {
        $this->asUser($this->admin());
        $this->createPerson('0912340001')->assertCreated();

        $this->createPerson('0912340001')->assertConflict()->assertJsonPath('error.code', 'IDENTIFICATION_TAKEN');
        $this->createPerson('0911112345')
            ->assertUnprocessable()
            ->assertJsonPath('error.details.fields.identification.0', 'La identificación no puede tener cuatro dígitos iguales consecutivos.');
    }

    public function test_an_account_can_be_created_later_for_an_existing_person(): void
    {
        $this->asUser($this->admin());
        $personId = $this->createPerson('0912340001')->json('data.id');

        $this->postJson(self::API.'/users', [
            'names' => 'Gabriela Sofía', 'last_names' => 'Mora Andrade', 'identification' => '0912340001',
            'username' => 'GMora2026', 'password' => 'Clave#2026', 'password_confirmation' => 'Clave#2026',
        ])->assertCreated()->assertJsonPath('data.person.id', $personId);

        $this->getJson(self::API."/persons/{$personId}")
            ->assertOk()
            ->assertJsonPath('data.account.username', 'GMora2026')
            ->assertJsonPath('data.account.email', 'gmoraa@mail.com');
    }

    public function test_list_is_paginated_filtered_and_sorted_on_the_server(): void
    {
        $this->asUser($this->admin());
        $this->createPerson('0912340001');
        $this->createPerson('0912340002', 'Andrés Felipe', 'Salazar Ruiz');
        $this->commonUser();

        // El admin y el usuario común tienen cuenta; las dos personas creadas no.
        $this->getJson(self::API.'/persons?has_account=0&sort=last_names&direction=asc')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.last_names', 'Mora Andrade')
            ->assertJsonPath('data.1.last_names', 'Salazar Ruiz');

        $this->getJson(self::API.'/persons?has_account=1')->assertOk()->assertJsonPath('meta.total', 2);

        $this->getJson(self::API.'/persons?search=salazar&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.identification', '0912340002');

        $this->getJson(self::API.'/persons?sort=password')->assertUnprocessable();
    }

    public function test_admin_updates_a_person_and_the_change_is_audited(): void
    {
        $this->asUser($this->admin());
        $personId = $this->createPerson('0912340001')->json('data.id');

        $this->patchJson(self::API."/persons/{$personId}", ['last_names' => 'Mora Vélez', 'birth_date' => null])
            ->assertOk()
            ->assertJsonPath('data.last_names', 'Mora Vélez')
            ->assertJsonPath('data.birth_date', null);

        $this->assertDatabaseHas('audit_logs', ['action' => 'PERSON_UPDATED', 'target_id' => $personId]);
    }

    public function test_cannot_take_an_identification_from_another_person(): void
    {
        $this->asUser($this->admin());
        $this->createPerson('0912340001');
        $otherId = $this->createPerson('0912340002', 'Andrés Felipe', 'Salazar Ruiz')->json('data.id');

        $this->patchJson(self::API."/persons/{$otherId}", ['identification' => '0912340001'])
            ->assertConflict()
            ->assertJsonPath('error.code', 'IDENTIFICATION_TAKEN');
    }

    public function test_the_person_of_another_admin_cannot_be_modified(): void
    {
        $otherAdmin = $this->admin();
        $this->asUser($this->admin());

        $this->patchJson(self::API."/persons/{$otherAdmin->person_id}", ['names' => 'Intruso'])->assertForbidden();
    }

    public function test_admin_edits_only_its_own_allowed_person_data(): void
    {
        $admin = $this->admin();
        $this->asUser($admin);

        $this->patchJson(self::API."/persons/{$admin->person_id}", ['names' => 'Nombre Propio'])->assertOk();
        $this->patchJson(self::API."/persons/{$admin->person_id}", ['identification' => '0987654321'])->assertForbidden();
    }

    public function test_deleting_requires_no_active_account(): void
    {
        $user = $this->commonUser();
        $this->asUser($this->admin());
        $personId = $this->createPerson('0912340001')->json('data.id');

        $this->deleteJson(self::API."/persons/{$user->person_id}")
            ->assertConflict()
            ->assertJsonPath('error.code', 'PERSON_HAS_ACTIVE_ACCOUNT');

        $this->deleteJson(self::API."/persons/{$personId}")->assertNoContent();
        $this->assertSoftDeleted('persons', ['id' => $personId]);
        $this->getJson(self::API."/persons/{$personId}")->assertNotFound()->assertJsonPath('error.code', 'PERSON_NOT_FOUND');

        // La identificación de una persona eliminada no se reutiliza.
        $this->createPerson('0912340001')->assertConflict();
    }

    public function test_a_person_can_be_deleted_after_its_account(): void
    {
        $user = $this->commonUser();
        $this->asUser($this->admin());

        $this->deleteJson(self::API."/users/{$user->id}")->assertNoContent();
        $this->deleteJson(self::API."/persons/{$user->person_id}")->assertNoContent();

        $this->assertNotNull(PersonModel::withTrashed()->find($user->person_id)?->deleted_at);
    }

    public function test_common_users_cannot_use_person_endpoints(): void
    {
        $user = $this->commonUser();
        $this->asUser($user);

        $this->getJson(self::API.'/persons')->assertForbidden();
        $this->getJson(self::API."/persons/{$user->person_id}")->assertForbidden();
        $this->postJson(self::API.'/persons', [])->assertForbidden();
        $this->patchJson(self::API."/persons/{$user->person_id}", ['names' => 'Otro'])->assertForbidden();
        $this->deleteJson(self::API."/persons/{$user->person_id}")->assertForbidden();
    }

    private function createPerson(string $identification, string $names = 'Gabriela Sofía', string $lastNames = 'Mora Andrade'): TestResponse
    {
        return $this->postJson(self::API.'/persons', [
            'names' => $names,
            'last_names' => $lastNames,
            'identification' => $identification,
            'birth_date' => '1994-02-11',
        ]);
    }
}
