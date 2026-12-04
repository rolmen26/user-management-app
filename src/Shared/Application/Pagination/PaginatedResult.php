<?php

namespace UserManagement\Shared\Application\Pagination;

/**
 * Página de resultados con sus metadatos.
 *
 * @template T
 */
final readonly class PaginatedResult
{
    /**
     * @param  list<T>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {}

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / max(1, $this->perPage)));
    }

    /**
     * @return array{total: int, page: int, per_page: int, last_page: int}
     */
    public function meta(): array
    {
        return [
            'total'     => $this->total,
            'page'      => $this->page,
            'per_page'  => $this->perPage,
            'last_page' => $this->lastPage(),
        ];
    }
}
