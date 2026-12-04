<?php

namespace UserManagement\Shared\Domain\Interfaces;

use DateTimeImmutable;

/**
 * Proporciona la fecha y hora actual.
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
