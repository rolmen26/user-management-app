<?php

namespace UserManagement\Application\UseCase\GetMenu;

use UserManagement\Application\Query\MenuQuery;
use UserManagement\Domain\User\Actor;

/**
 * Obtiene el menú del usuario según sus roles.
 */
final readonly class GetMenuHandler
{
    public function __construct(
        private MenuQuery $query,
    ) {}

    /**
     * @return list<array{name: string, path: string, icon: string|null}>
     */
    public function __invoke(Actor $actor): array
    {
        return $this->query->forRoles($actor->roles);
    }
}
