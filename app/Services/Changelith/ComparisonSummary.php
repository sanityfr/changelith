<?php

namespace App\Services\Changelith;

use App\Enums\ChangeType;

/**
 * The added / removed / modified / unchanged tallies for a comparison.
 *
 * Mirrors the four `total_*` columns on the `comparisons` table so the summary
 * shown to the user and the summary stored in the database cannot drift apart.
 */
final readonly class ComparisonSummary
{
    public function __construct(
        public int $added = 0,
        public int $removed = 0,
        public int $modified = 0,
        public int $unchanged = 0,
    ) {}

    /**
     * @param  list<RowDifference>  $differences
     */
    public static function fromDifferences(array $differences): self
    {
        $counts = array_fill_keys(
            array_map(fn (ChangeType $type): string => $type->value, ChangeType::cases()),
            0,
        );

        foreach ($differences as $difference) {
            $counts[$difference->changeType->value]++;
        }

        return new self(
            added: $counts[ChangeType::Added->value],
            removed: $counts[ChangeType::Removed->value],
            modified: $counts[ChangeType::Modified->value],
            unchanged: $counts[ChangeType::Unchanged->value],
        );
    }

    public function total(): int
    {
        return $this->added + $this->removed + $this->modified + $this->unchanged;
    }
}
