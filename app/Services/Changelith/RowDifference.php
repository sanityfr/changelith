<?php

namespace App\Services\Changelith;

use App\Enums\ChangeType;

/**
 * One record's outcome inside a comparison.
 *
 * Values are keyed by column name and hold the *normalized* value that was
 * actually compared — the same value {@see CsvNormalizerService} produced — so
 * a result can always be explained without re-reading the files.
 */
final readonly class RowDifference
{
    /**
     * @param  array<string, string|null>  $oldValues  Normalized values from the old file; empty for an added record.
     * @param  array<string, string|null>  $newValues  Normalized values from the new file; empty for a removed record.
     * @param  list<string>|null  $changedFields  Columns whose values differ; null unless the record was modified.
     */
    public function __construct(
        public string $recordKey,
        public ChangeType $changeType,
        public array $oldValues,
        public array $newValues,
        public ?array $changedFields = null,
    ) {}
}
