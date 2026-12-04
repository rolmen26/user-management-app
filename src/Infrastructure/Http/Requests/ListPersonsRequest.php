<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use UserManagement\Application\Query\PersonListCriteria;

/**
 * Valida los filtros del listado de personas.
 */
class ListPersonsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'has_account' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(PersonListCriteria::SORTABLE)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.PersonListCriteria::MAX_PER_PAGE],
        ];
    }

    public function toCriteria(): PersonListCriteria
    {
        $hasAccount = $this->validated('has_account');

        return new PersonListCriteria(
            search: $this->validated('search'),
            hasAccount: $hasAccount === null ? null : filter_var($hasAccount, FILTER_VALIDATE_BOOLEAN),
            sortBy: $this->validated('sort') ?? 'created_at',
            sortDirection: $this->validated('direction') ?? 'desc',
            page: (int) ($this->validated('page') ?? 1),
            perPage: (int) ($this->validated('per_page') ?? 15),
        );
    }
}
