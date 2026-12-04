<?php

namespace UserManagement\Application\Service;

use UserManagement\Application\Support\DateInput;
use UserManagement\Domain\Exception\IdentificationAlreadyRegistered;
use UserManagement\Domain\Person\Person;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Shared\Domain\Exception\ValidationError;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Crea y edita los datos de una persona validando la unicidad de la identificación.
 */
final readonly class PersonWriter
{
    /** Campos de la persona que se pueden editar. */
    public const FIELDS = ['names', 'last_names', 'birth_date', 'identification'];

    public function __construct(
        private PersonRepository $persons,
        private Clock $clock,
    ) {}

    /**
     * @throws ValidationError|IdentificationAlreadyRegistered
     */
    public function register(string $names, string $lastNames, string $identification, ?string $birthDate): Person
    {
        $identification = Identification::fromString($identification);

        $person = Person::register(
            PersonName::fromString($names, 'names'),
            PersonName::fromString($lastNames, 'last_names'),
            $identification,
            DateInput::parse($birthDate, 'birth_date'),
            $this->clock->now(),
        );

        // Incluye personas eliminadas: una identificación nunca se reutiliza.
        if ($this->persons->identificationExists($identification)) {
            throw new IdentificationAlreadyRegistered;
        }

        return $this->persons->save($person);
    }

    /**
     * Aplica los cambios recibidos y guarda la persona.
     *
     * @param  array<string, mixed>  $changes
     *
     * @throws ValidationError|IdentificationAlreadyRegistered
     */
    public function update(Person $person, array $changes): Person
    {
        if (isset($changes['names']) || isset($changes['last_names'])) {
            $person->rename(
                PersonName::fromString($changes['names'] ?? $person->names()->value, 'names'),
                PersonName::fromString($changes['last_names'] ?? $person->lastNames()->value, 'last_names'),
            );
        }

        if (array_key_exists('birth_date', $changes)) {
            $person->changeBirthDate(DateInput::parse($changes['birth_date'], 'birth_date'), $this->clock->now());
        }

        if (isset($changes['identification'])) {
            $identification = Identification::fromString($changes['identification']);

            if (! $identification->equals($person->identification())) {
                if ($this->persons->identificationExists($identification, $person->id())) {
                    throw new IdentificationAlreadyRegistered;
                }

                $person->changeIdentification($identification);
            }
        }

        return $this->persons->save($person);
    }

    /**
     * Datos de la persona para la auditoría.
     *
     * @return array<string, string|null>
     */
    public function snapshot(Person $person): array
    {
        return [
            'names' => $person->names()->value,
            'last_names' => $person->lastNames()->value,
            'birth_date' => $person->birthDate()?->format('Y-m-d'),
            'identification' => $person->identification()->value,
        ];
    }
}
