<?php

namespace UserManagement\Application\Query;

/**
 * Filtros, orden y paginación del listado de personas.
 */
final readonly class PersonListCriteria
{
    public const SORTABLE = ['created_at', 'last_names', 'names', 'identification'];

    public const MAX_PER_PAGE = 100;

    public function __construct(
        public ?string $search = null,
        public ?bool $hasAccount = null,
        public string $sortBy = 'created_at',
        public string $sortDirection = 'desc',
        public int $page = 1,
        public int $perPage = 15,
    ) {}
}
