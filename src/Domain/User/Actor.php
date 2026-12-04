<?php

namespace UserManagement\Domain\User;

/**
 * Usuario que ejecuta una acción y sus roles.
 */
final readonly class Actor
{
    /**
     * @param  list<RoleName>  $roles
     */
    public function __construct(
        public int $userId,
        public array $roles,
        public ?int $sessionId = null,
    ) {}

    public function isAdmin(): bool
    {
        return in_array(RoleName::ADMIN, $this->roles, true);
    }

    public function is(int $userId): bool
    {
        return $this->userId === $userId;
    }
}
