<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use UserManagement\Application\Query\UserListCriteria;
use UserManagement\Domain\User\RoleName;
use UserManagement\Domain\User\UserStatus;

/**
 * Valida los filtros del listado de usuarios.
 */
class ListUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'role' => ['nullable', Rule::enum(RoleName::class)],
            'sort' => ['nullable', Rule::in(UserListCriteria::SORTABLE)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.UserListCriteria::MAX_PER_PAGE],
        ];
    }

    public function toCriteria(): UserListCriteria
    {
        return new UserListCriteria(
            search: $this->validated('search'),
            status: UserStatus::tryFrom((string) $this->validated('status')),
            role: RoleName::tryFrom((string) $this->validated('role')),
            sortBy: $this->validated('sort') ?? 'created_at',
            sortDirection: $this->validated('direction') ?? 'desc',
            page: (int) ($this->validated('page') ?? 1),
            perPage: (int) ($this->validated('per_page') ?? 15),
        );
    }
}
