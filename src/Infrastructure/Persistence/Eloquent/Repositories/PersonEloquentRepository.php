<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Database\Eloquent\Builder;
use UserManagement\Domain\Exception\IdentificationAlreadyRegistered;
use UserManagement\Domain\Person\Person;
use UserManagement\Domain\Repository\PersonRepository;
use UserManagement\Domain\ValueObject\Identification;
use UserManagement\Domain\ValueObject\PersonName;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;

/**
 * Repositorio de personas con Eloquent.
 */
final class PersonEloquentRepository implements PersonRepository
{
    use TranslatesUniqueViolations;

    public function findById(int $id): ?Person
    {
        $model = PersonModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function lockById(int $id): ?Person
    {
        $model = PersonModel::query()->whereKey($id)->lockForUpdate()->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function lockByIdentification(Identification $identification): ?Person
    {
        $model = PersonModel::query()->where('identification', $identification->value)->lockForUpdate()->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function identificationExists(Identification $identification, ?int $exceptPersonId = null): bool
    {
        return PersonModel::withTrashed()
            ->where('identification', $identification->value)
            ->when($exceptPersonId !== null, fn (Builder $q) => $q->whereKeyNot($exceptPersonId))
            ->exists();
    }

    public function save(Person $person): Person
    {
        return $this->translatingUniqueViolations(function () use ($person): Person {
            $model = $person->id() === null ? new PersonModel : PersonModel::query()->findOrFail($person->id());

            $model->fill([
                'names' => $person->names()->value,
                'last_names' => $person->lastNames()->value,
                'identification' => $person->identification()->value,
                'birth_date' => $person->birthDate()?->format('Y-m-d'),
            ])->save();

            return $this->toDomain($model);
        }, [
            'persons_identification_unique' => fn () => new IdentificationAlreadyRegistered,
        ]);
    }

    public function delete(int $id): void
    {
        PersonModel::query()->whereKey($id)->delete();
    }

    private function toDomain(PersonModel $model): Person
    {
        return Person::fromPersistence(
            id: $model->id,
            names: PersonName::fromString($model->names, 'names'),
            lastNames: PersonName::fromString($model->last_names, 'last_names'),
            identification: Identification::fromString($model->identification),
            birthDate: $model->birth_date,
        );
    }
}
