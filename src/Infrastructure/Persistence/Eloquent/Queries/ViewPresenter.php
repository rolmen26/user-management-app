<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Queries;

use DateTimeInterface;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * Convierte modelos en los arreglos que devuelve la API.
 */
final class ViewPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function user(UserModel $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'status' => $user->status->value,
            'roles' => self::roles($user),
            'failed_attempts' => $user->failed_attempts,
            'has_active_session' => (bool) $user->getAttribute('has_active_session'),
            'last_login_at' => self::date($user->last_login_at),
            'created_at' => self::date($user->created_at),
            'person' => self::personData($user->person),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function person(PersonModel $person): array
    {
        $user = $person->user;

        return [
            ...self::personData($person),
            'created_at' => self::date($person->created_at),
            'account' => $user === null ? null : [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'status' => $user->status->value,
                'roles' => self::roles($user),
            ],
        ];
    }

    public static function date(?DateTimeInterface $value): ?string
    {
        return $value?->format(DateTimeInterface::ATOM);
    }

    /**
     * @return array<string, mixed>
     */
    private static function personData(PersonModel $person): array
    {
        return [
            'id' => $person->id,
            'names' => $person->names,
            'last_names' => $person->last_names,
            'identification' => $person->identification,
            'birth_date' => $person->birth_date?->format('Y-m-d'),
        ];
    }

    /**
     * @return list<string>
     */
    private static function roles(UserModel $user): array
    {
        return $user->roles->map(fn (RoleModel $role) => $role->name)->sort()->values()->all();
    }
}
