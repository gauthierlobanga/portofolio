<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class SearchTerm
{
    /**
     * Normalize a user-supplied search input: ignore non-strings, strip control
     * characters, collapse whitespace, trim, and cap length.
     */
    public static function normalize(mixed $value, int $maxLength = 120): string
    {
        if (! is_string($value)) {
            return '';
        }

        $sanitized = preg_replace('/\p{C}+/u', '', $value) ?? '';
        $collapsed = preg_replace('/\s+/u', ' ', trim($sanitized)) ?? '';

        if ($collapsed === '') {
            return '';
        }

        return mb_substr($collapsed, 0, max(1, $maxLength));
    }

    /**
     * Escape SQL LIKE wildcard characters so user input is matched literally (MySQL default escape).
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    /**
     * Build a safe SQL LIKE pattern from raw user input (MySQL default escape).
     */
    public static function like(mixed $value, bool $prefixOnly = false, int $maxLength = 120): string
    {
        $normalized = self::normalize($value, $maxLength);

        if ($normalized === '') {
            return '';
        }

        $escaped = self::escapeLike($normalized);

        return $prefixOnly ? $escaped.'%' : '%'.$escaped.'%';
    }

    /**
     * Apply a portable literal LIKE constraint (`ESCAPE '!'`) for one or more trusted columns.
     * Works identically on MySQL, MariaDB, SQLite, and PostgreSQL.
     *
     * @param  string|list<string>  $columns
     */
    public static function whereLike(
        Builder $query,
        string|array $columns,
        mixed $value,
        bool $prefixOnly = false,
        int $maxLength = 120,
    ): Builder {
        $pattern = self::portableLikePattern($value, $prefixOnly, $maxLength);

        if ($pattern === '') {
            return $query;
        }

        $columnList = is_array($columns) ? $columns : [$columns];

        if ($columnList === []) {
            return $query;
        }

        if (count($columnList) === 1) {
            return self::applyRawLike($query, $columnList[0], $pattern, 'and');
        }

        return $query->where(static function (Builder $nested) use ($columnList, $pattern): void {
            foreach ($columnList as $column) {
                self::applyRawLike($nested, $column, $pattern, 'or');
            }
        });
    }

    /**
     * Apply a portable literal OR LIKE constraint (`ESCAPE '!'`) for a single trusted column.
     */
    public static function orWhereLike(
        Builder $query,
        string $column,
        mixed $value,
        bool $prefixOnly = false,
        int $maxLength = 120,
    ): Builder {
        $pattern = self::portableLikePattern($value, $prefixOnly, $maxLength);

        if ($pattern === '') {
            return $query;
        }

        return self::applyRawLike($query, $column, $pattern, 'or');
    }

    /**
     * Build a LIKE pattern escaped with `!` for use with `ESCAPE '!'`.
     */
    public static function portableLikePattern(
        mixed $value,
        bool $prefixOnly = false,
        int $maxLength = 120,
    ): string {
        $normalized = self::normalize($value, $maxLength);

        if ($normalized === '') {
            return '';
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $normalized);

        return $prefixOnly ? $escaped.'%' : '%'.$escaped.'%';
    }

    private static function applyRawLike(Builder $query, string $column, string $pattern, string $boolean): Builder
    {
        $wrapped = $query->getGrammar()->wrap($column);

        return $query->whereRaw("{$wrapped} LIKE ? ESCAPE '!'", [$pattern], $boolean);
    }
}
