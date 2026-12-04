<?php

namespace Tests\Feature\Users;

use Illuminate\Testing\TestResponse;
use Tests\Feature\ApiTestCase;

/**
 * Pruebas de duplicidad y del listado de usuarios.
 */
class UserDuplicatesTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->asUser($this->admin());
    }

    public function test_generates_the_email_and_adds_a_numeric_suffix_when_it_exists(): void
    {
        $this->create('1203574901', 'JPiguave01')->assertCreated()->assertJsonPath('data.email', 'jpiguavel@mail.com');
        $this->create('1203574902', 'JPiguave02')->assertCreated()->assertJsonPath('data.email', 'jpiguavel1@mail.com');
        $this->create('1203574903', 'JPiguave03')->assertCreated()->assertJsonPath('data.email', 'jpiguavel2@mail.com');
    }

    public function test_rejects_a_duplicated_identification(): void
    {
        $this->create('1203574901', 'JPiguave01')->assertCreated();

        $this->create('1203574901', 'OtroUser01')->assertConflict()->assertJsonPath('error.code', 'PERSON_HAS_ACCOUNT');
    }

    public function test_rejects_a_duplicated_username_ignoring_case(): void
    {
        $this->create('1203574901', 'JPiguave01')->assertCreated();

        $this->create('1203574902', 'jpiguave01X')->assertCreated();
        $this->create('1203574903', 'JPIGUAVE01')->assertConflict()->assertJsonPath('error.code', 'USERNAME_TAKEN');
    }

    public function test_reports_every_invalid_field(): void
    {
        $this->postJson(self::API.'/users', [
            'names' => 'J', 'last_names' => 'Loor', 'identification' => '1203333301',
            'username' => 'corto', 'password' => 'sin mayus', 'password_confirmation' => 'sin mayus',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['fields' => ['names', 'identification', 'username', 'password']]]]);
    }

    public function test_list_is_paginated_filtered_and_sorted_on_the_server(): void
    {
        $this->create('1203574901', 'JPiguave01');
        $this->create('1203574902', 'JPiguave02');
        $this->create('0923456781', 'CMendoza01', 'Carlos Eduardo', 'Mendoza Ruiz');

        $this->getJson(self::API.'/users?search=piguave&sort=username&direction=desc&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.username', 'JPiguave02');

        $this->getJson(self::API.'/users?sort=password')->assertUnprocessable();
    }

    private function create(string $identification, string $username, string $names = 'Juan Alberto', string $lastNames = 'Piguave Loor'): TestResponse
    {
        return $this->postJson(self::API.'/users', [
            'names' => $names,
            'last_names' => $lastNames,
            'identification' => $identification,
            'username' => $username,
            'password' => 'Clave#2026',
            'password_confirmation' => 'Clave#2026',
        ]);
    }
}
