<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Queries;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use UserManagement\Application\Query\DashboardQuery;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\AuthEventModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserSessionModel;

/**
 * Calcula los indicadores del dashboard con conteos de Eloquent.
 */
final readonly class EloquentDashboardQuery implements DashboardQuery
{
    private const DAYS = 7;

    public function __construct(
        private string $reportTimezone,
    ) {}

    public function metrics(DateTimeImmutable $now): array
    {
        $now = CarbonImmutable::instance($now)->utc();
        $todayStart = $now->setTimezone($this->reportTimezone)->startOfDay()->utc();
        $weekStart = $todayStart->subDays(self::DAYS - 1);

        $byStatus = [];
        foreach (UserStatus::cases() as $status) {
            $byStatus[strtolower($status->value)] = UserModel::query()->where('status', $status->value)->count();
        }

        return [
            'accounts' => ['total' => array_sum($byStatus), ...$byStatus],
            'sessions' => [
                'active' => UserSessionModel::query()->active($now)->count(),
                'logins_today' => $this->countEvents(AuthEventType::LOGIN_SUCCESS, $todayStart, $now),
            ],
            'failed_attempts' => [
                'today' => $this->countEvents(AuthEventType::LOGIN_FAILED, $todayStart, $now),
                'last_7_days' => $this->countEvents(AuthEventType::LOGIN_FAILED, $weekStart, $now),
                'accounts_locked_last_7_days' => $this->countEvents(AuthEventType::ACCOUNT_LOCKED, $weekStart, $now),
            ],
            'daily_logins' => $this->dailyLogins($weekStart, $now),
        ];
    }

    /**
     * Inicios exitosos y fallidos por día.
     *
     * @return list<array{day: string, successful: int, failed: int}>
     */
    private function dailyLogins(CarbonImmutable $from, CarbonImmutable $now): array
    {
        $days = [];

        for ($start = $from; $start <= $now; $start = $start->addDay()) {
            $end = $start->addDay();
            $successful = $this->countEvents(AuthEventType::LOGIN_SUCCESS, $start, $end);
            $failed = $this->countEvents(AuthEventType::LOGIN_FAILED, $start, $end);

            if ($successful + $failed > 0) {
                $days[] = [
                    'day' => $start->setTimezone($this->reportTimezone)->toDateString(),
                    'successful' => $successful,
                    'failed' => $failed,
                ];
            }
        }

        return $days;
    }

    /**
     * Cantidad de eventos de un tipo en [desde, hasta).
     */
    private function countEvents(AuthEventType $type, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return AuthEventModel::query()
            ->where('event', $type->value)
            ->where('occurred_at', '>=', $from)
            ->where('occurred_at', '<', $to)
            ->count();
    }
}
