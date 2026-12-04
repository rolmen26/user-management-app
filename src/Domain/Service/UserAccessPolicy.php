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
     * @throws ActionNotAllowed
     */
    public function ensureIsAdmin(Actor $actor): void
    {
        if (! $actor->isAdmin()) {
            throw new ActionNotAllowed;
        }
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
