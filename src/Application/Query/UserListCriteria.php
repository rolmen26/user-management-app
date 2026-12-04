<?php

namespace UserManagement\Application\Query;

use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\UserStatus;

/**
 * Filtros, orden y paginación del listado de usuarios.
 */
final readonly class UserListCriteria
{
    public const SORTABLE = ['created_at', 'username', 'email', 'status', 'last_login_at', 'last_names'];

    public const MAX_PER_PAGE = 100;

    public function __construct(
        public ?string $search = null,
        public ?UserStatus $status = null,
        public ?RoleName $role = null,
        public string $sortBy = 'created_at',
        public string $sortDirection = 'desc',
        public int $page = 1,
        public int $perPage = 15,
    ) {}
}
