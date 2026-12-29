<?php

namespace App\Services\Changelith;

use App\Enums\ChangeType;

/**
 * Decides what happened to a single record by comparing its normalized values
 * on each side (C4).
 *
 * This is deliberately separate from the matching in {@see ComparisonService}:
 * the rule for "modified" — which columns count, and what an empty value means —
 * lives in one place that can be read and tested on its own.
 */
final class DifferenceClassifier
{
    /**
     * Classify one record. Pass null for the side where the record is absent.
     *
     * @param  array<string, string|null>|null  $oldValues  Normalized old values, or null when the record is new.
     * @param  array<string, string|null>|null  $newValues  Normalized new values, or null when the record was removed.
     * @param  list<string>  $columns  Columns to compare, in display order.
     */
    public function classify(
        string $recordKey,
        ?array $oldValues,
        ?array $newValues,
        array $columns,
    ): RowDifference {
        if ($oldValues === null) {
            return new RowDifference($recordKey, ChangeType::Added, [], $newValues ?? []);
        }

        if ($newValues === null) {
            return new RowDifference($recordKey, ChangeType::Removed, $oldValues, []);
        }

        $changedFields = [];

        foreach ($columns as $column) {
            // A value absent on one side is compared as null, so a column that
            // appears in only one file reads as a change rather than an error.
            if (($oldValues[$column] ?? null) !== ($newValues[$column] ?? null)) {
                $changedFields[] = $column;
            }
        }

        if ($changedFields === []) {
            return new RowDifference($recordKey, ChangeType::Unchanged, $oldValues, $newValues);
        }

        return new RowDifference($recordKey, ChangeType::Modified, $oldValues, $newValues, $changedFields);
    }
}
