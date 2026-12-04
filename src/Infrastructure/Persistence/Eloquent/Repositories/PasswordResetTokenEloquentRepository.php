<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Repositories;

use DateTimeImmutable;
use UserManagement\Domain\PasswordReset\PasswordResetToken;
use UserManagement\Domain\Repository\PasswordResetTokenRepository;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PasswordResetTokenModel;

/**
 * Repositorio de tokens de recuperación con Eloquent.
 */
final class PasswordResetTokenEloquentRepository implements PasswordResetTokenRepository
{
    public function save(PasswordResetToken $token): PasswordResetToken
    {
        $model = $token->id() === null ? new PasswordResetTokenModel : PasswordResetTokenModel::query()->findOrFail($token->id());

        $model->fill([
            'user_id' => $token->userId(),
            'token_hash' => $token->tokenHash(),
            'expires_at' => $token->expiresAt(),
            'used_at' => $token->usedAt(),
        ])->save();

        return $this->toDomain($model);
    }

    public function invalidatePendingForUser(int $userId, DateTimeImmutable $now): void
    {
        PasswordResetTokenModel::query()
            ->where('user_id', $userId)
            ->whereNull('used_at')
            ->update(['used_at' => $now]);
    }

    public function lockByHash(string $tokenHash): ?PasswordResetToken
    {
        $model = PasswordResetTokenModel::query()->where('token_hash', $tokenHash)->lockForUpdate()->first();

        return $model ? $this->toDomain($model) : null;
    }

    private function toDomain(PasswordResetTokenModel $model): PasswordResetToken
    {
        return PasswordResetToken::fromPersistence(
            id: $model->id,
            userId: $model->user_id,
            tokenHash: $model->token_hash,
            expiresAt: $model->expires_at,
            usedAt: $model->used_at,
        );
    }
}
