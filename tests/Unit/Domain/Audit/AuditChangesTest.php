<?php

namespace Tests\Unit\Domain\Audit;

use PHPUnit\Framework\TestCase;
use UserManagement\Domain\Audit\AuditChanges;

/**
 * Pruebas del filtrado de datos sensibles en la auditoría.
 */
class AuditChangesTest extends TestCase
{
    public function test_redacts_secrets(): void
    {
        $changes = AuditChanges::of(['username' => 'Usuario01', 'password' => 'Secreta#1', 'nested' => ['token' => 'abc']]);

        $this->assertSame(AuditChanges::REDACTED, $changes->values['password']);
        $this->assertSame(AuditChanges::REDACTED, $changes->values['nested']['token']);
        $this->assertSame('Usuario01', $changes->values['username']);
    }

    public function test_diff_keeps_only_changed_fields(): void
    {
        $changes = AuditChanges::diff(['status' => 'ACTIVE', 'names' => 'Ana'], ['status' => 'INACTIVE', 'names' => 'Ana']);

        $this->assertSame(['status' => ['from' => 'ACTIVE', 'to' => 'INACTIVE']], $changes->values);
    }
}
