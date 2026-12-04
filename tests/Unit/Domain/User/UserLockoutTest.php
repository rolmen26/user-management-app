<?php

namespace Tests\Unit\Domain\User;

use PHPUnit\Framework\TestCase;
use UserManagement\Domain\Exception\UserNotBlocked;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\User;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Domain\ValueObject\EmailAddress;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Pruebas del bloqueo por intentos fallidos.
 */
class UserLockoutTest extends TestCase
{
    public function test_blocks_on_the_third_consecutive_failure(): void
    {
        $user = $this->user();

        $this->assertFalse($user->registerFailedLogin(3));
        $this->assertFalse($user->registerFailedLogin(3));
        $this->assertTrue($user->registerFailedLogin(3));
        $this->assertSame(UserStatus::BLOCKED, $user->status());
    }

    public function test_successful_login_resets_the_consecutive_counter(): void
    {
        $user = $this->user();
        $user->registerFailedLogin(3);
        $user->registerFailedLogin(3);

        $user->registerSuccessfulLogin(new \DateTimeImmutable);
        $user->registerFailedLogin(3);

        $this->assertSame(1, $user->failedAttempts());
        $this->assertSame(UserStatus::ACTIVE, $user->status());
    }

    public function test_unblock_restores_access(): void
    {
        $user = $this->user();
        foreach (range(1, 3) as $_) {
            $user->registerFailedLogin(3);
        }

        $user->unblock();

        $this->assertSame(UserStatus::ACTIVE, $user->status());
        $this->assertSame(0, $user->failedAttempts());
    }

    public function test_cannot_unblock_an_active_account(): void
    {
        $this->expectException(UserNotBlocked::class);

        $this->user()->unblock();
    }

    public function test_blocked_status_cannot_be_assigned_manually(): void
    {
        $this->expectException(ValidationError::class);

        $this->user()->changeStatus(UserStatus::BLOCKED);
    }

    private function user(): User
    {
        return User::register(1, Username::fromString('Usuario01'), EmailAddress::fromString('u@mail.com'), 'hash', [RoleName::USER]);
    }
}
