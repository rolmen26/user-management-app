<?php

namespace UserManagement\Domain\Service;

use UserManagement\Domain\Exception\ActionNotAllowed;
use UserManagement\Domain\User\Actor;
use UserManagement\Domain\User\User;

/**
 * Decide qué puede hacer cada usuario según su rol y si es dueño del recurso.
 */
final class UserAccessPolicy
{
    /**
     * Campos que un usuario puede editar de su propia cuenta.
     */
    public const SELF_EDITABLE = ['names', 'last_names', 'birth_date', 'password'];

    /**
     * Campos que un administrador puede editar de un usuario común.
     */
    public const ADMIN_EDITABLE = ['names', 'last_names', 'birth_date', 'identification', 'username', 'status'];

    /**
     * @throws ActionNotAllowed
     */
    public function ensureIsAdmin(Actor $actor): void
    {
        if (! $actor->isAdmin()) {
            throw new ActionNotAllowed;
        }
    }

    /**
     * @throws ActionNotAllowed
     */
    public function ensureCanView(Actor $actor, int $targetUserId): void
    {
        if (! $actor->isAdmin() && ! $actor->is($targetUserId)) {
            throw new ActionNotAllowed;
        }
    }

    /**
     * Devuelve los campos que el actor puede editar del usuario.
     *
     * @return list<string>
     */
    public function editableFields(Actor $actor, User $target): array
    {
        if ($actor->is((int) $target->id())) {
            return self::SELF_EDITABLE;
        }

        if ($actor->isAdmin() && ! $target->isAdmin()) {
            return self::ADMIN_EDITABLE;
        }

        return [];
    }

    /**
     * @param  list<string>  $requestedFields
     *
     * @throws ActionNotAllowed Si algún campo no está permitido para el actor.
     */
    public function ensureCanEdit(Actor $actor, User $target, array $requestedFields): void
    {
        $allowed = $this->editableFields($actor, $target);

        if ($allowed === [] || array_diff($requestedFields, $allowed) !== []) {
            throw new ActionNotAllowed;
        }
    }

    /**
     * Valida que el actor pueda editar los campos de una persona, con o sin cuenta.
     *
     * @param  list<string>  $requestedFields
     *
     * @throws ActionNotAllowed
     */
    public function ensureCanEditPerson(Actor $actor, ?User $account, array $requestedFields): void
    {
        if ($account === null) {
            $this->ensureIsAdmin($actor);

            return;
        }

        $this->ensureCanEdit($actor, $account, $requestedFields);
    }

    /**
     * Valida que un admin pueda gestionar a un usuario común que no sea él mismo.
     *
     * @throws ActionNotAllowed
     */
    public function ensureCanManage(Actor $actor, User $target): void
    {
        if (! $actor->isAdmin() || $target->isAdmin() || $actor->is((int) $target->id())) {
            throw new ActionNotAllowed;
        }
    }
}
