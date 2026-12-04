<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PersonModelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de la tabla persons.
 *
 * @property int $id
 * @property string $names
 * @property string $last_names
 * @property string $identification
 * @property CarbonImmutable|null $birth_date
 * @property CarbonImmutable|null $deleted_at
 */
class PersonModel extends Model
{
    /** @use HasFactory<PersonModelFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'persons';

    protected $fillable = ['names', 'last_names', 'identification', 'birth_date'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'deleted_at' => 'immutable_datetime',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(UserModel::class, 'person_id');
    }

    protected static function newFactory(): PersonModelFactory
    {
        return PersonModelFactory::new();
    }
}
