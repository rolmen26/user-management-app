<?php

namespace UserManagement\Domain\Repository;

use UserManagement\Domain\Person\Person;
use UserManagement\Domain\ValueObject\Identification;

/**
 * Persistencia de personas.
 */
interface PersonRepository
{
    public function findById(int $id): ?Person;

    /**
     * Obtiene la persona bloqueando su fila (FOR UPDATE).
     */
    public function lockById(int $id): ?Person;

    /**
     * Obtiene por identificación una persona no eliminada, bloqueando su fila.
     */
    public function lockByIdentification(Identification $identification): ?Person;

    /**
     * Indica si la identificación existe, incluidas personas eliminadas.
     */
    public function identificationExists(Identification $identification, ?int $exceptPersonId = null): bool;

    public function save(Person $person): Person;

    /**
     * Elimina lógicamente la persona.
     */
    public function delete(int $id): void;
}
