<?php

namespace UserManagement\Shared\Domain\Exception;

/**
 * Error por conflicto con el estado actual (HTTP 409).
 */
abstract class ConflictError extends DomainError {}
