<?php

namespace UserManagement\Infrastructure\Persistence\Eloquent\Queries;

use Illuminate\Database\Eloquent\Builder;

/**
 * Aplica una búsqueda por palabras: cada palabra debe aparecer en alguna de las columnas.
 */
final class SearchTerms
{
    private const MAX_WORDS = 5;

    /**
     * @param  callable(Builder, string): void  $matchWord  Agrega las condiciones OR para una palabra.
     */
    public static function apply(Builder $query, ?string $search, callable $matchWord): void
    {
        $words = array_slice(preg_split('/\s+/', trim((string) $search), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, self::MAX_WORDS);

        foreach ($words as $word) {
            $pattern = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $matchWord($q, $pattern));
        }
    }
}
