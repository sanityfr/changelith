<?php

namespace App\Services\Changelith;

use App\Enums\ChangeType;
use App\Models\Comparison;
use App\Models\ComparisonResult;

/**
 * Rebuilds a {@see ComparisonOutcome} from the rows stored on a saved
 * comparison, so the same export and display code serves both a freshly-run
 * comparison and one reopened later.
 *
 * The compared columns are recovered from the stored values: the engine writes
 * every compared column into {@see ComparisonResult::$old_values} /
 * {@see ComparisonResult::$new_values}, so the first row carries the full
 * column set (a removed record has the old side, an added record the new side).
 */
final class ComparisonOutcomeBuilder
{
    /**
     * The columns that were compared, in the order the engine wrote them.
     *
     * @return list<string>
     */
    public function columns(Comparison $comparison): array
    {
        $first = $comparison->results()
            ->orderBy('id')
            ->first(['id', 'old_values', 'new_values']);

        if ($first === null) {
            return [];
        }

        $values = $first->old_values ?? $first->new_values ?? [];

        return array_keys($values);
    }

    public function build(Comparison $comparison): ComparisonOutcome
    {
        /** @var list<RowDifference> $differences */
        $differences = [];

        $comparison->results()
            ->orderBy('id')
            ->chunkById(500, function ($results) use (&$differences): void {
                foreach ($results as $result) {
                    $differences[] = $this->toDifference($result);
                }
            });

        return new ComparisonOutcome(
            differences: $differences,
            summary: new ComparisonSummary(
                added: $comparison->total_added,
                removed: $comparison->total_removed,
                modified: $comparison->total_modified,
                unchanged: $comparison->total_unchanged,
            ),
            columns: $this->columns($comparison),
        );
    }

    private function toDifference(ComparisonResult $result): RowDifference
    {
        return new RowDifference(
            recordKey: $result->record_key,
            changeType: $result->change_type,
            oldValues: $result->old_values ?? [],
            newValues: $result->new_values ?? [],
            // Only a modification carries a meaningful "changed columns" list.
            changedFields: $result->change_type === ChangeType::Modified
                ? array_values($result->changed_fields ?? [])
                : null,
        );
    }
}
