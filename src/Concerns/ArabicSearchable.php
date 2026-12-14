<?php

namespace Ameen\ArabicSearch\Concerns;

use Ameen\ArabicSearch\ArabicNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps normalized copies of your text columns and searches them.
 *
 * On the model:
 *   protected $arabicSearchable = ['title', 'body'];                 // shadow columns title_search, body_search
 *   protected $arabicSearchable = ['title' => 'title_normalized'];   // or name them yourself
 *
 * Then: Product::arabicSearch('احمد')->get();
 *
 * @mixin Model
 */
trait ArabicSearchable
{
    public static function bootArabicSearchable(): void
    {
        static::saving(function (Model $model) {
            /** @var Model&ArabicSearchable $model */
            $model->fillArabicSearchColumns();
        });
    }

    /**
     * Source column => shadow column.
     *
     * @return array<string, string>
     */
    public function arabicSearchColumns(): array
    {
        $suffix = config('arabic-search.column_suffix', '_search');
        $columns = [];

        foreach ((array) ($this->arabicSearchable ?? []) as $source => $shadow) {
            if (is_int($source)) {
                $columns[$shadow] = $shadow.$suffix;
            } else {
                $columns[$source] = $shadow;
            }
        }

        return $columns;
    }

    /** Copy every source column into its shadow column, normalized. */
    public function fillArabicSearchColumns(bool $force = false): void
    {
        $normalizer = app(ArabicNormalizer::class);

        foreach ($this->arabicSearchColumns() as $source => $shadow) {
            if ($force || ! $this->exists || $this->isDirty($source) || $this->getAttribute($shadow) === null) {
                $value = $this->getAttribute($source);
                $this->setAttribute($shadow, $value === null ? null : $normalizer->normalize(is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE)));
            }
        }
    }

    /**
     * Find rows that contain every word of $term (or any word, with $mode = 'any').
     *
     * @param  list<string>|string|null  $columns  Source columns to search; all searchable columns by default.
     */
    public function scopeArabicSearch(Builder $query, ?string $term, array|string|null $columns = null, string $mode = 'all'): Builder
    {
        $words = app(ArabicNormalizer::class)->words($term, (int) config('arabic-search.min_word_length', 1));

        if ($words === []) {
            return $query;
        }

        $map = $this->arabicSearchColumns();
        $shadows = $columns === null
            ? array_values($map)
            : array_map(fn ($c) => $map[$c] ?? throw new \InvalidArgumentException("[{$c}] is not an Arabic searchable column."), (array) $columns);

        $grammar = $query->getQuery()->getGrammar();
        $wrapped = array_map(fn ($shadow) => $grammar->wrap($this->getTable().'.'.$shadow), $shadows);

        return $query->where(function (Builder $outer) use ($words, $wrapped, $mode) {
            foreach ($words as $word) {
                // "!" as the escape character works the same on MySQL, PostgreSQL, SQLite and SQL Server.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';

                $clause = function (Builder $inner) use ($wrapped, $like) {
                    foreach ($wrapped as $column) {
                        $inner->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$like]);
                    }
                };

                $mode === 'any' ? $outer->orWhere($clause) : $outer->where($clause);
            }
        });
    }
}
