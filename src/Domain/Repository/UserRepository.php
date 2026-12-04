<?php

namespace UserManagement\Domain\Repository;

use UserManagement\Domain\User\User;
use UserManagement\Domain\ValueObject\EmailAddress;
use UserManagement\Domain\ValueObject\Username;

/**
 * Persistencia de usuarios.
 */
interface UserRepository
{
    public function findById(int $id): ?User;

    /**
     * Obtiene el usuario bloqueando su fila (FOR UPDATE).
     */
    public function lockById(int $id): ?User;

    /**
     * Obtiene por correo o usuario (sin distinguir mayúsculas), bloqueando su fila.
     */
    public function lockByLogin(string $identifier): ?User;

    public function findByEmail(EmailAddress $email): ?User;

    public function usernameExists(Username $username, ?int $exceptUserId = null): bool;

    /**
     * Indica si la persona tiene cuenta, incluidas cuentas eliminadas.
     */
    public function personHasAccount(int $personId): bool;

    /**
     * Obtiene la cuenta no eliminada de la persona.
     */
    public function findByPersonId(int $personId): ?User;

    /**
     * Guarda el usuario y sus roles.
     */
    public function save(User $user): User;

    /**
     * Elimina lógicamente el usuario.
     */
    public function delete(int $id): void;
}
