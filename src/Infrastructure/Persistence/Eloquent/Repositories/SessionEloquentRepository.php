<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Repositories;

use DateTimeImmutable;
use UserManagement\Domain\Exception\ActiveSessionExists;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\Session\UserSession;
use UserManagement\Domain\ValueObject\ClientContext;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserSessionModel;

/**
 * Repositorio de sesiones con Eloquent.
 */
final class SessionEloquentRepository implements SessionRepository
{
    use TranslatesUniqueViolations;

    public function findById(int $id): ?UserSession
    {
        $model = UserSessionModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function findOpenForUser(int $userId): ?UserSession
    {
        $model = UserSessionModel::query()->where('user_id', $userId)->whereNull('ended_at')->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function findByTokenHash(string $tokenHash): ?UserSession
    {
        $model = UserSessionModel::query()->where('token_hash', $tokenHash)->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function save(UserSession $session): UserSession
    {
        return $this->translatingUniqueViolations(function () use ($session): UserSession {
            $model = $session->id() === null ? new UserSessionModel : UserSessionModel::query()->findOrFail($session->id());

            $model->fill([
                'user_id' => $session->userId(),
                'token_hash' => $session->tokenHash(),
                'ip_address' => $session->client()->ipAddress,
                'user_agent' => $session->client()->userAgent,
                'started_at' => $session->startedAt(),
                'last_activity_at' => $session->lastActivityAt(),
                'expires_at' => $session->expiresAt(),
                'ended_at' => $session->endedAt(),
                'end_reason' => $session->endReason(),
            ])->save();

            return $this->toDomain($model);
        }, [
            // Índice de sesión única: ya hay otra sesión abierta.
            'user_sessions_one_open_per_user' => fn () => new ActiveSessionExists,
        ]);
    }

    public function endAllForUser(int $userId, SessionEndReason $reason, DateTimeImmutable $now): int
    {
        return UserSessionModel::query()
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->update(['ended_at' => $now, 'end_reason' => $reason->value]);
    }

    private function toDomain(UserSessionModel $model): UserSession
    {
        return UserSession::fromPersistence(
            id: $model->id,
            userId: $model->user_id,
            tokenHash: $model->token_hash,
            client: new ClientContext($model->ip_address, $model->user_agent),
            startedAt: $model->started_at,
            lastActivityAt: $model->last_activity_at,
            expiresAt: $model->expires_at,
            endedAt: $model->ended_at,
            endReason: $model->end_reason,
        );
    }
}
