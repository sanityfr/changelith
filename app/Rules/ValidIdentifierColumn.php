<?php

namespace App\Rules;

use App\Services\Changelith\ComparisonService;
use App\Services\Changelith\CsvParseException;
use App\Services\Changelith\CsvParserService;
use App\Services\Changelith\ParsedCsv;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Checks that the column the user chose to match records by can actually be
 * used as an identifier (B6): it must exist in both files, and its values must
 * be present and unique in each file. The failures name the offending values
 * and rows so the user knows exactly what to fix.
 *
 * This mirrors, in validation language, the rule {@see ComparisonService}
 * enforces when it runs; the run request uses this so the error appears on the
 * form rather than as an exception.
 */
final class ValidIdentifierColumn implements ValidationRule
{
    public function __construct(
        private readonly string $oldPath,
        private readonly string $newPath,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Choose a column to match records by.');

            return;
        }

        $parser = new CsvParserService;

        try {
            $old = $parser->parse($this->oldPath);
            $new = $parser->parse($this->newPath);
        } catch (CsvParseException) {
            // The upload step already validated both files; if one cannot be
            // read now there is nothing useful to say about the column.
            return;
        }

        if (! $old->hasHeader($value) || ! $new->hasHeader($value)) {
            $fail("The column ':column' is not present in both files.")
                ->translate(['column' => $value]);

            return;
        }

        $this->checkFile($old, $value, 'old file', $fail);
        $this->checkFile($new, $value, 'new file', $fail);
    }

    private function checkFile(ParsedCsv $csv, string $column, string $label, Closure $fail): void
    {
        $index = $csv->indexOf($column);

        if ($index === null) {
            return;
        }

        $seen = [];
        $emptyRows = [];
        $duplicates = [];

        foreach ($csv->rows as $offset => $row) {
            // Mirrors the comparison's normalization for identifiers: a value
            // that is empty after trimming is missing.
            $key = trim($row[$index] ?? '');

            if ($key === '') {
                $emptyRows[] = $offset + 1;

                continue;
            }

            if (isset($seen[$key])) {
                $duplicates[$key] = true;

                continue;
            }

            $seen[$key] = true;
        }

        if ($emptyRows !== []) {
            $fail("The column ':column' is empty for :count row(s) in the {$label} (first at data row :row). Every record needs an identifier.")
                ->translate([
                    'column' => $column,
                    'count' => count($emptyRows),
                    'row' => $emptyRows[0],
                ]);

            return;
        }

        if ($duplicates !== []) {
            $values = array_keys($duplicates);
            $shown = implode(', ', array_slice($values, 0, 5));
            $extra = count($values) - min(count($values), 5);

            $fail("The column ':column' has duplicate values in the {$label} ({$shown}".($extra > 0 ? " (+{$extra} more)" : '').'). Each record must be unique so it can be matched.')
                ->translate(['column' => $column]);
        }
    }
}
