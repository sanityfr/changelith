<?php

namespace App\Services\Changelith;

/**
 * Everything a completed comparison produced: the per-record outcomes, the
 * tallies, and the columns that were actually compared.
 */
final readonly class ComparisonOutcome
{
    /**
     * @param  list<RowDifference>  $differences  Old-file rows in file order, followed by records that only exist in the new file.
     * @param  list<string>  $columns  Columns compared (the identifier column is not included).
     */
    public function __construct(
        public array $differences,
        public ComparisonSummary $summary,
        public array $columns,
    ) {}
}
