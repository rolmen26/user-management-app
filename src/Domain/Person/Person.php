<?php

namespace UserManagement\Domain\Person;

use DateTimeImmutable;
use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Persona natural, con a lo sumo una cuenta de usuario.
 */
final class Person
{
    private function __construct(
        private ?int $id,
        private PersonName $names,
        private PersonName $lastNames,
        private Identification $identification,
        private ?DateTimeImmutable $birthDate,
    ) {}

    /**
     * @throws ValidationError
     */
    public static function register(
        PersonName $names,
        PersonName $lastNames,
        Identification $identification,
        ?DateTimeImmutable $birthDate,
        DateTimeImmutable $today,
    ): self {
        self::ensureValidBirthDate($birthDate, $today);

        return new self(null, $names, $lastNames, $identification, $birthDate);
    }

    public static function fromPersistence(
        int $id,
        PersonName $names,
        PersonName $lastNames,
        Identification $identification,
        ?DateTimeImmutable $birthDate,
    ): self {
        return new self($id, $names, $lastNames, $identification, $birthDate);
    }

    public function rename(PersonName $names, PersonName $lastNames): void
    {
        $this->names = $names;
        $this->lastNames = $lastNames;
    }

    public function changeIdentification(Identification $identification): void
    {
        $this->identification = $identification;
    }

    /**
     * @throws ValidationError
     */
    public function changeBirthDate(?DateTimeImmutable $birthDate, DateTimeImmutable $today): void
    {
        self::ensureValidBirthDate($birthDate, $today);
        $this->birthDate = $birthDate;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function names(): PersonName
    {
        return $this->names;
    }

    public function lastNames(): PersonName
    {
        return $this->lastNames;
    }

    public function identification(): Identification
    {
        return $this->identification;
    }

    public function birthDate(): ?DateTimeImmutable
    {
        return $this->birthDate;
    }

    /**
     * @throws ValidationError
     */
    public static function ensureValidBirthDate(?DateTimeImmutable $birthDate, DateTimeImmutable $today): void
    {
        if ($birthDate !== null && $birthDate > $today) {
            throw new ValidationError('birth_date', 'La fecha de nacimiento no puede ser futura.');
        }
    }
}
