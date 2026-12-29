<?php

namespace App\Services\Changelith;

/**
 * Compares two parsed CSV files by a chosen identifier column (C3).
 *
 * Records are matched through two keyed maps — one lookup per record — so the
 * cost is linear in the number of rows rather than a nested scan (ADR-03).
 * Cell comparison itself is delegated to {@see CsvNormalizerService} (which
 * decides when two values count as equal) and {@see DifferenceClassifier}
 * (which decides what the difference means).
 */
final class ComparisonService
{
    public function __construct(
        private readonly CsvNormalizerService $normalizer,
        private readonly DifferenceClassifier $classifier,
    ) {}

    /**
     * @param  list<string>|null  $columns  Columns to compare; null means every column except the identifier.
     *
     * @throws ComparisonException when the identifier column is missing, or its values are empty or repeated.
     */
    public function compare(
        ParsedCsv $old,
        ParsedCsv $new,
        string $identifierColumn,
        NormalizationOptions $options,
        ?array $columns = null,
    ): ComparisonOutcome {
        $oldIdentifierIndex = $old->indexOf($identifierColumn);
        $newIdentifierIndex = $new->indexOf($identifierColumn);

        if ($oldIdentifierIndex === null || $newIdentifierIndex === null) {
            throw ComparisonException::missingIdentifierColumn($identifierColumn);
        }

        $columns ??= $this->resolveColumns($old, $new, $identifierColumn);

        $oldRows = $this->keyedRows($old, $oldIdentifierIndex, $columns, $options);
        $newRows = $this->keyedRows($new, $newIdentifierIndex, $columns, $options);

        $differences = [];

        // Every record from the old file, in file order.
        foreach ($oldRows as $key => $values) {
            $differences[] = $this->classifier->classify($key, $values, $newRows[$key] ?? null, $columns);
        }

        // Records that only exist in the new file, in file order.
        foreach ($newRows as $key => $values) {
            if (! array_key_exists($key, $oldRows)) {
                $differences[] = $this->classifier->classify($key, null, $values, $columns);
            }
        }

        return new ComparisonOutcome(
            differences: $differences,
            summary: ComparisonSummary::fromDifferences($differences),
            columns: $columns,
        );
    }

    /**
     * Columns present in either file, minus the identifier, in old-file order.
     *
     * @return list<string>
     */
    private function resolveColumns(ParsedCsv $old, ParsedCsv $new, string $identifierColumn): array
    {
        $columns = $old->headers;

        foreach ($new->headers as $header) {
            if (! in_array($header, $columns, true)) {
                $columns[] = $header;
            }
        }

        return array_values(array_filter(
            $columns,
            fn (string $column): bool => $column !== $identifierColumn,
        ));
    }

    /**
     * Index a file's rows by their normalized identifier, normalizing each
     * compared value along the way.
     *
     * @param  list<string>  $columns
     * @return array<string, array<string, string|null>>
     *
     * @throws ComparisonException when an identifier is empty or repeated.
     */
    private function keyedRows(
        ParsedCsv $csv,
        int $identifierIndex,
        array $columns,
        NormalizationOptions $options,
    ): array {
        $columnIndexes = [];

        foreach ($columns as $column) {
            $columnIndexes[$column] = $csv->indexOf($column);
        }

        $rows = [];
        $empty = [];
        $duplicates = [];

        foreach ($csv->rows as $offset => $row) {
            $key = $this->normalizer->normalize($row[$identifierIndex] ?? null, $options);

            if ($key === null) {
                $empty[] = $offset + 1;

                continue;
            }

            if (array_key_exists($key, $rows)) {
                $duplicates[] = $key;

                continue;
            }

            $values = [];

            foreach ($columnIndexes as $column => $index) {
                $values[$column] = $index === null
                    ? null
                    : $this->normalizer->normalize($row[$index] ?? null, $options);
            }

            $rows[$key] = $values;
        }

        if ($empty !== []) {
            throw ComparisonException::emptyIdentifiers($empty);
        }

        if ($duplicates !== []) {
            throw ComparisonException::duplicateIdentifiers(array_values(array_unique($duplicates)));
        }

        return $rows;
    }
}
