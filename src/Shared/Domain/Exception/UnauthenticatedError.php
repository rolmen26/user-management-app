<?php

namespace UserManagement\Shared\Domain\Exception;

/**
 * Error por falta de sesión válida (HTTP 401).
 */
abstract class UnauthenticatedError extends DomainError {}
