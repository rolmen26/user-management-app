<?php

namespace Tests\Unit\Domain\Session;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\Session\SessionLifetime;
use UserManagement\Domain\Session\UserSession;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Pruebas del vencimiento de sesiones.
 */
class SessionLifetimeTest extends TestCase
{
    private SessionLifetime $lifetime;

    protected function setUp(): void
    {
        $this->lifetime = new SessionLifetime(idleMinutes: 30, absoluteMinutes: 480, touchIntervalSeconds: 60);
    }

    public function test_expires_after_idle_time(): void
    {
        $start = new DateTimeImmutable('2026-01-01 08:00:00');
        $session = UserSession::start(1, 'hash', ClientContext::unknown(), $this->lifetime, $start);

        $this->assertFalse($session->isExpiredAt($start->modify('+29 minutes')));
        $this->assertTrue($session->isExpiredAt($start->modify('+30 minutes')));
    }

    public function test_activity_extends_up_to_the_absolute_limit(): void
    {
        $start = new DateTimeImmutable('2026-01-01 08:00:00');
        $session = UserSession::start(1, 'hash', ClientContext::unknown(), $this->lifetime, $start);

        $this->assertTrue($session->touch($this->lifetime, $start->modify('+20 minutes')));
        $this->assertFalse($session->isExpiredAt($start->modify('+45 minutes')));

        $session->touch($this->lifetime, $start->modify('+470 minutes'));
        $this->assertEquals($start->modify('+480 minutes'), $session->expiresAt());
    }

    public function test_ended_session_is_not_open(): void
    {
        $session = UserSession::start(1, 'hash', ClientContext::unknown(), $this->lifetime, new DateTimeImmutable);
        $session->end(SessionEndReason::LOGOUT, new DateTimeImmutable);

        $this->assertFalse($session->isOpen());
        $this->assertSame(SessionEndReason::LOGOUT, $session->endReason());
    }
}
