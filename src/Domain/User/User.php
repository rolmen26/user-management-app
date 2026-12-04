<?php

namespace UserManagement\Domain\User;

use DateTimeImmutable;
use UserManagement\Domain\Exception\UserNotBlocked;
use UserManagement\Domain\ValueObject\EmailAddress;
use UserManagement\Domain\ValueObject\Username;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Cuenta de usuario: bloqueo por intentos fallidos y cambios de estado.
 */
final class User
{
    /**
     * @param  list<RoleName>  $roles
     */
    private function __construct(
        private readonly ?int $id,
        private readonly int $personId,
        private Username $username,
        private readonly EmailAddress $email,
        private string $passwordHash,
        private UserStatus $status,
        private int $failedAttempts,
        private readonly array $roles,
        private ?DateTimeImmutable $lastLoginAt,
    ) {}

    /**
     * Crea una cuenta nueva activa.
     *
     * @param  list<RoleName>  $roles
     */
    public static function register(
        int $personId,
        Username $username,
        EmailAddress $email,
        string $passwordHash,
        array $roles,
    ): self {
        return new self(null, $personId, $username, $email, $passwordHash, UserStatus::ACTIVE, 0, $roles, null);
    }

    /**
     * Reconstruye el usuario desde la BD.
     *
     * @param  list<RoleName>  $roles
     */
    public static function fromPersistence(
        int $id,
        int $personId,
        Username $username,
        EmailAddress $email,
        string $passwordHash,
        UserStatus $status,
        int $failedAttempts,
        array $roles,
        ?DateTimeImmutable $lastLoginAt,
    ): self {
        return new self($id, $personId, $username, $email, $passwordHash, $status, $failedAttempts, $roles, $lastLoginAt);
    }

    /**
     * Registra un intento fallido y bloquea la cuenta al llegar al máximo.
     *
     * @return bool true si este intento provocó el bloqueo.
     */
    public function registerFailedLogin(int $maxAttempts): bool
    {
        if ($this->status === UserStatus::BLOCKED) {
            return false;
        }

        $this->failedAttempts++;

        if ($this->failedAttempts >= $maxAttempts) {
            $this->status = UserStatus::BLOCKED;

            return true;
        }

        return false;
    }

    public function registerSuccessfulLogin(DateTimeImmutable $now): void
    {
        $this->failedAttempts = 0;
        $this->lastLoginAt = $now;
    }

    /**
     * @throws UserNotBlocked
     */
    public function unblock(): void
    {
        if ($this->status !== UserStatus::BLOCKED) {
            throw new UserNotBlocked;
        }

        $this->status = UserStatus::ACTIVE;
        $this->failedAttempts = 0;
    }

    /**
     * @throws ValidationError Si se intenta asignar un estado no permitido.
     */
    public function changeStatus(UserStatus $status): void
    {
        if (! $status->isAssignable()) {
            throw new ValidationError('status', 'El estado bloqueado solo se asigna por intentos fallidos.');
        }

        if ($this->status === UserStatus::BLOCKED) {
            throw new ValidationError('status', 'La cuenta está bloqueada: use la acción de desbloqueo.');
        }

        $this->status = $status;
    }

    public function changeUsername(Username $username): void
    {
        $this->username = $username;
    }

    public function changePassword(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
        $this->failedAttempts = 0;
    }

    public function isAdmin(): bool
    {
        return in_array(RoleName::ADMIN, $this->roles, true);
    }

    public function canAuthenticate(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function personId(): int
    {
        return $this->personId;
    }

    public function username(): Username
    {
        return $this->username;
    }

    public function email(): EmailAddress
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function status(): UserStatus
    {
        return $this->status;
    }

    public function failedAttempts(): int
    {
        return $this->failedAttempts;
    }

    /**
     * @return list<RoleName>
     */
    public function roles(): array
    {
        return $this->roles;
    }

    public function lastLoginAt(): ?DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function toActor(?int $sessionId = null): Actor
    {
        return new Actor((int) $this->id, $this->roles, $sessionId);
    }
}
