<?php

namespace App\Services\Changelith;

use RuntimeException;

/**
 * Raised when two files cannot be compared meaningfully — a missing identifier
 * column, or identifier values that are empty or repeated. The comparison is
 * refused rather than guessed at, so a stored result is always unambiguous.
 */
final class ComparisonException extends RuntimeException
{
    public static function missingIdentifierColumn(string $column): self
    {
        return new self("The identifier column '{$column}' was not found in both files.");
    }

    /**
     * @param  list<string>  $keys
     */
    public static function duplicateIdentifiers(array $keys): self
    {
        return new self(
            'The identifier column has duplicate values ('.self::preview($keys).'). '.
            'Each record must be unique so it can be matched.'
        );
    }

    /**
     * @param  list<int>  $rows
     */
    public static function emptyIdentifiers(array $rows): self
    {
        return new self(
            'The identifier column is empty for data row(s) '.self::preview($rows).'. '.
            'Every record needs an identifier so it can be matched.'
        );
    }

    /**
     * @param  list<int|string>  $values
     */
    private static function preview(array $values): string
    {
        $shown = array_slice($values, 0, 5);
        $extra = count($values) - count($shown);

        return implode(', ', $shown).($extra > 0 ? " (+{$extra} more)" : '');
    }
}
