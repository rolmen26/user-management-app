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

    public function test_admin_can_edit_common_user_admin_fields(): void
    {
        $this->policy->ensureCanEdit($this->actor(1, RoleName::ADMIN), $this->user(2, RoleName::USER), ['username', 'status']);

        $this->addToAssertionCount(1);
    }

    public function test_admin_cannot_edit_another_admin(): void
    {
        $this->expectException(ActionNotAllowed::class);

        $this->policy->ensureCanEdit($this->actor(1, RoleName::ADMIN), $this->user(2, RoleName::ADMIN), ['names']);
    }

    public function test_user_cannot_edit_another_user(): void
    {
        $this->expectException(ActionNotAllowed::class);

        $this->policy->ensureCanEdit($this->actor(1, RoleName::USER), $this->user(2, RoleName::USER), ['names']);
    }

    public function test_user_can_edit_own_allowed_fields(): void
    {
        $this->policy->ensureCanEdit($this->actor(1, RoleName::USER), $this->user(1, RoleName::USER), ['names', 'password']);

        $this->addToAssertionCount(1);
    }

    public function test_user_cannot_change_own_username_or_status(): void
    {
        $this->expectException(ActionNotAllowed::class);

        $this->policy->ensureCanEdit($this->actor(1, RoleName::USER), $this->user(1, RoleName::USER), ['status']);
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

    public function test_only_owner_or_admin_can_view(): void
    {
        $this->policy->ensureCanView($this->actor(5, RoleName::USER), 5);
        $this->policy->ensureCanView($this->actor(1, RoleName::ADMIN), 5);

        $this->expectException(ActionNotAllowed::class);
        $this->policy->ensureCanView($this->actor(6, RoleName::USER), 5);
    }

    public function test_person_without_account_is_managed_only_by_admins(): void
    {
        $this->policy->ensureCanEditPerson($this->actor(1, RoleName::ADMIN), null, ['identification']);

        $this->expectException(ActionNotAllowed::class);
        $this->policy->ensureCanEditPerson($this->actor(2, RoleName::USER), null, ['names']);
    }

    public function test_person_with_account_follows_the_user_rules(): void
    {
        $this->policy->ensureCanEditPerson($this->actor(1, RoleName::ADMIN), $this->user(2, RoleName::USER), ['identification']);

        $this->expectException(ActionNotAllowed::class);
        $this->policy->ensureCanEditPerson($this->actor(1, RoleName::ADMIN), $this->user(2, RoleName::ADMIN), ['names']);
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
