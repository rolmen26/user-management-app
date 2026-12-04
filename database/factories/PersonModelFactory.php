<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use UserManagement\Infrastructure\Persistence\Eloquent\Models\PersonModel;

/**
 * Genera personas de prueba con identificaciones válidas.
 *
 * @extends Factory<PersonModel>
 */
class PersonModelFactory extends Factory
{
    protected $model = PersonModel::class;

    public function definition(): array
    {
        return [
            'names' => 'Persona '.$this->faker->randomElement(['Andrea', 'Bruno', 'Camila', 'Diego']),
            'last_names' => 'Prueba '.$this->faker->randomElement(['Alvarado', 'Benitez', 'Cedeño', 'Duran']),
            'identification' => self::identification(),
            'birth_date' => '1990-01-01',
        ];
    }

    /**
     * Identificación válida: 10 dígitos sin cuatro iguales consecutivos.
     */
    public static function identification(): string
    {
        do {
            $value = (string) random_int(1000000000, 9999999999);
        } while (preg_match('/(\d)\1{3}/', $value) === 1);

        return $value;
    }
}
