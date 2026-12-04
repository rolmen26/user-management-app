<?php

namespace UserManagement\Shared\Infrastructure\Time;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Devuelve la hora actual del sistema.
 */
final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return CarbonImmutable::now();
    }
}
