<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use UserManagement\Application\Query\UserListCriteria;
use UserManagement\Application\Query\UserQuery;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\AuthEventModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserSessionModel;
use UserManagement\Shared\Application\Pagination\PaginatedResult;

/**
 * Consulta usuarios con Eloquent para listados, detalle y bienvenida.
 */
final class EloquentUserQuery implements UserQuery
{
    private const SORT_COLUMNS = ['created_at', 'username', 'email', 'status', 'last_login_at'];

    public function paginate(UserListCriteria $criteria): PaginatedResult
    {
        $query = $this->baseQuery();

        SearchTerms::apply($query, $criteria->search, function (Builder $q, string $pattern): void {
            $q->whereLike('username', $pattern)
                ->orWhereLike('email', $pattern)
                ->orWhereHas('person', fn (Builder $p) => $p
                    ->whereLike('names', $pattern)
                    ->orWhereLike('last_names', $pattern)
                    ->orWhereLike('identification', $pattern));
        });

        $query
            ->when($criteria->status, fn (Builder $q, $status) => $q->where('status', $status->value))
            ->when($criteria->role, fn (Builder $q, $role) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', $role->value)));

        $this->applySort($query, $criteria);

        $page = $query->paginate($criteria->perPage, ['*'], 'page', $criteria->page);

        return new PaginatedResult(
            items: $page->getCollection()->map(fn (UserModel $user) => ViewPresenter::user($user))->all(),
            total: $page->total(),
            page: $page->currentPage(),
            perPage: $page->perPage(),
        );
    }

    public function findDetails(int $userId): ?array
    {
        $user = $this->baseQuery()->find($userId);

        return $user ? ViewPresenter::user($user) : null;
    }

    public function activitySummary(int $userId, ?int $currentSessionId): array
    {
        $currentStart = $currentSessionId !== null
            ? UserSessionModel::query()->whereKey($currentSessionId)->value('started_at')
            : null;

        $lastSession = UserSessionModel::query()
            ->where('user_id', $userId)
            ->when($currentSessionId !== null, fn (Builder $q) => $q->whereKeyNot($currentSessionId))
            ->latest('started_at')
            ->first();

        $failed = fn () => AuthEventModel::query()
            ->where('user_id', $userId)
            ->where('event', AuthEventType::LOGIN_FAILED->value);

        $sinceLastSession = $failed()
            ->when($lastSession !== null, fn (Builder $q) => $q->where('occurred_at', '>', $lastSession->started_at))
            ->when($currentStart !== null, fn (Builder $q) => $q->where('occurred_at', '<=', $currentStart))
            ->count();

        $recent = $failed()
            ->latest('occurred_at')
            ->limit(5)
            ->get(['occurred_at', 'ip_address'])
            ->map(fn (AuthEventModel $event) => [
                'occurred_at' => ViewPresenter::date($event->occurred_at),
                'ip_address' => $event->ip_address,
            ])
            ->all();

        return [
            'last_session' => $lastSession ? [
                'started_at' => ViewPresenter::date($lastSession->started_at),
                'ended_at' => ViewPresenter::date($lastSession->ended_at),
                'end_reason' => $lastSession->end_reason?->value,
                'ip_address' => $lastSession->ip_address,
            ] : null,
            'failed_attempts' => [
                'since_last_session' => $sinceLastSession,
                'total' => $failed()->count(),
                'recent' => $recent,
            ],
        ];
    }

    /**
     * Consulta base: usuarios con persona, roles y sesión activa.
     *
     * @return Builder<UserModel>
     */
    private function baseQuery(): Builder
    {
        return UserModel::query()
            ->with(['person', 'roles'])
            ->withExists(['sessions as has_active_session' => fn (Builder $q) => $q->active(CarbonImmutable::now())]);
    }

    /**
     * @param  Builder<UserModel>  $query
     */
    private function applySort(Builder $query, UserListCriteria $criteria): void
    {
        $direction = $criteria->sortDirection === 'asc' ? 'asc' : 'desc';

        if ($criteria->sortBy === 'last_names') {
            $query->orderBy(
                PersonModel::query()->select('last_names')->whereColumn('persons.id', 'users.person_id'),
                $direction,
            );
        } else {
            $query->orderBy(in_array($criteria->sortBy, self::SORT_COLUMNS, true) ? $criteria->sortBy : 'created_at', $direction);
        }

        $query->orderBy('id');
    }
}
