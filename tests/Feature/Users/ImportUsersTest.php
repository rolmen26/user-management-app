<?php

namespace Tests\Feature\Users;

use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Feature\ApiTestCase;

/**
 * Pruebas de la carga masiva de usuarios.
 */
class ImportUsersTest extends ApiTestCase
{
    public function test_imports_rows_reports_errors_and_does_not_duplicate_on_reprocess(): void
    {
        $this->asUser($this->admin());
        $file = base_path('docs/samples/usuarios.csv');

        $first = $this->import($file)->assertOk();

        $first->assertJsonPath('data.summary', ['total' => 5, 'created' => 3, 'skipped_duplicate' => 1, 'errors' => 1]);
        $first->assertJsonPath('data.rows.3.status', 'error');
        $this->assertEqualsCanonicalizing(
            ['names', 'identification', 'birth_date', 'username'],
            array_keys($first->json('data.rows.3.errors')),
        );

        // Reprocesar el mismo archivo no crea duplicados.
        $this->import($file)->assertOk()->assertJsonPath('data.summary.created', 0)->assertJsonPath('data.summary.skipped_duplicate', 4);
        $this->assertDatabaseCount('users', 4);
    }

    public function test_rejects_files_with_missing_columns(): void
    {
        $this->asUser($this->admin());
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "names,identification\nAna,0912340001\n");

        $this->import($path)->assertUnprocessable()->assertJsonPath('error.details.fields.file.0', 'Faltan columnas en el archivo: last_names, username.');
    }

    public function test_only_admins_can_import(): void
    {
        $this->asUser($this->commonUser());

        $this->import(base_path('docs/samples/usuarios.csv'))->assertForbidden();
    }

    private function import(string $path): TestResponse
    {
        return $this->post(self::API.'/users/import', [
            'file' => new UploadedFile($path, 'usuarios.csv', 'text/csv', null, true),
        ], ['Accept' => 'application/json']);
    }
}
