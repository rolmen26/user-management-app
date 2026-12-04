<?php

namespace UserManagement\Shared\Domain\Exception;

/**
 * Error por falta de permisos (HTTP 403).
 */
abstract class ForbiddenError extends DomainError {}
