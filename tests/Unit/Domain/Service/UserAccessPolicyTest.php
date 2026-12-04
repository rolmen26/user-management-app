<?php

namespace Tests\Unit\Domain\Service;

use PHPUnit\Framework\TestCase;
use UserManagement\Domain\Exception\ActionNotAllowed;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Domain\User\Actor;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\User;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Domain\ValueObject\EmailAddress;
use UserManagement\Domain\ValueObject\Username;

/**
 * Pruebas de las reglas de permisos.
 */
class UserAccessPolicyTest extends TestCase
{
    private UserAccessPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new UserAccessPolicy;
    }

    public function test_admin_cannot_manage_itself_or_another_admin(): void
    {
        $admin = $this->actor(1, RoleName::ADMIN);

        foreach ([$this->user(1, RoleName::ADMIN), $this->user(2, RoleName::ADMIN)] as $target) {
            try {
                $this->policy->ensureCanManage($admin, $target);
                $this->fail('Debió rechazarse.');
            } catch (ActionNotAllowed) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function actor(int $id, RoleName $role): Actor
    {
        return new Actor($id, [$role]);
    }

    private function user(int $id, RoleName $role): User
    {
        return User::fromPersistence(
            $id, $id, Username::fromString('Usuario0'.$id), EmailAddress::fromString("u{$id}@mail.com"),
            'hash', UserStatus::ACTIVE, 0, [$role], null,
        );
    }
}
