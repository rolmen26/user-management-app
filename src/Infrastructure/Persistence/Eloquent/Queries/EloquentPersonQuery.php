<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Queries;

use Illuminate\Database\Eloquent\Builder;
use UserManagement\Application\Query\PersonListCriteria;
use UserManagement\Application\Query\PersonQuery;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;
use UserManagement\Shared\Application\Pagination\PaginatedResult;

/**
 * Consulta personas con su cuenta vigente usando Eloquent.
 */
final class EloquentPersonQuery implements PersonQuery
{
    public function paginate(PersonListCriteria $criteria): PaginatedResult
    {
        $query = $this->baseQuery();

        SearchTerms::apply($query, $criteria->search, function (Builder $q, string $pattern): void {
            $q->whereLike('names', $pattern)
                ->orWhereLike('last_names', $pattern)
                ->orWhereLike('identification', $pattern);
        });

        $query->when($criteria->hasAccount !== null, fn (Builder $q) => $criteria->hasAccount ? $q->has('user') : $q->doesntHave('user'));

        $sortBy = in_array($criteria->sortBy, PersonListCriteria::SORTABLE, true) ? $criteria->sortBy : 'created_at';
        $query->orderBy($sortBy, $criteria->sortDirection === 'asc' ? 'asc' : 'desc')->orderBy('id');

        $page = $query->paginate($criteria->perPage, ['*'], 'page', $criteria->page);

        return new PaginatedResult(
            items: $page->getCollection()->map(fn (PersonModel $person) => ViewPresenter::person($person))->all(),
            total: $page->total(),
            page: $page->currentPage(),
            perPage: $page->perPage(),
        );
    }

    public function findDetails(int $personId): ?array
    {
        $person = $this->baseQuery()->find($personId);

        return $person ? ViewPresenter::person($person) : null;
    }

    /**
     * Consulta base: personas con su cuenta y roles.
     *
     * @return Builder<PersonModel>
     */
    private function baseQuery(): Builder
    {
        return PersonModel::query()->with('user.roles');
    }
}
