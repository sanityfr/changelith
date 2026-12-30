<?php

namespace App\Services\Changelith;

use App\Enums\ComparisonPhase;
use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Support\Str;

/**
 * Turns a staged comparison into a stored one, in two halves (B7, G1).
 *
 * `start()` is the request half: it creates the `pending` comparison row and
 * archives the uploads under it. `execute()` is the worker half: it parses the
 * archived files, compares them, stores the results and marks the comparison
 * completed. Splitting them is what lets the expensive work run on the queue.
 *
 * Parsing and matching already live in their own services; this class only
 * coordinates them. Results are inserted in chunks (D4) so a large comparison
 * never has to hold one INSERT statement per row.
 */
final class ComparisonRunner
{
    /** How many result rows are inserted per statement. */
    private const INSERT_CHUNK = 500;

    /** How many records may pass before progress is written to the row (G3). */
    private const PROGRESS_STEP = 500;

    /** The disk the archived uploads live on (ADR-05). */
    private const DISK = 'local';

    public function __construct(
        private readonly CsvParserService $parser,
        private readonly ComparisonService $comparison,
        private readonly ComparisonDraftStore $drafts,
        private readonly FilesystemFactory $files,
    ) {}

    /**
     * Create the pending comparison for a staged draft and archive its uploads.
     *
     * @param  list<string>  $columns  Columns to compare; an empty list compares none.
     */
    public function start(
        ComparisonDraft $draft,
        User $user,
        string $identifierColumn,
        array $columns,
        NormalizationOptions $options,
    ): Comparison {
        $comparison = $user->comparisons()->create([
            'name' => $this->name($draft),
            'identifier_column' => $identifierColumn,
            'status' => ComparisonStatus::Pending,
            'comparison_options' => $options->toArray(),
            'compared_columns' => $columns,
            'old_file_name' => $draft->old->name,
            'old_file_path' => '',
            'new_file_name' => $draft->new->name,
            'new_file_path' => '',
        ]);

        $paths = $this->drafts->archive($draft, "comparisons/{$comparison->id}");
        $comparison->update(['old_file_path' => $paths['old'], 'new_file_path' => $paths['new']]);

        // The uploads now live under the comparison; the draft is spent.
        $this->drafts->forget();

        return $comparison;
    }

    /**
     * Run a started comparison and store its results (the queued half).
     *
     * @throws ComparisonException when the identifier column is missing, or its values are empty or repeated.
     * @throws CsvParseException when either archived upload cannot be read.
     */
    public function execute(Comparison $comparison): void
    {
        $old = $this->parser->parse($this->path($comparison->old_file_path));
        $new = $this->parser->parse($this->path($comparison->new_file_path));

        $outcome = $this->comparison->compare(
            $old,
            $new,
            $comparison->identifier_column,
            NormalizationOptions::fromArray($comparison->comparison_options),
            $comparison->compared_columns,
            function (int $current, int $total) use ($comparison): void {
                $this->reportProgress($comparison, ComparisonPhase::Comparing, $current, $total);
            },
        );

        $this->storeResults($comparison, $outcome);

        $comparison->update([
            'status' => ComparisonStatus::Completed,
            'failure_reason' => null,
            'progress_phase' => null,
            'progress_current' => 0,
            'progress_total' => 0,
            'total_added' => $outcome->summary->added,
            'total_removed' => $outcome->summary->removed,
            'total_modified' => $outcome->summary->modified,
            'total_unchanged' => $outcome->summary->unchanged,
        ]);
    }

    /**
     * Whether both archived uploads are still stored (G2).
     *
     * A retry replays the stored files, so it can only be offered while they
     * are there — the scheduled cleanup (G5) removes the uploads of comparisons
     * that are past the retention window, after which the user has to upload
     * the files again.
     */
    public function uploadsExist(Comparison $comparison): bool
    {
        $disk = $this->files->disk(self::DISK);

        return $disk->exists($comparison->old_file_path)
            && $disk->exists($comparison->new_file_path);
    }

    /**
     * Put a failed comparison back into the queue (G2).
     *
     * The comparison keeps its identifier, columns and options, so a retry is
     * the same run again rather than a new configuration. Any rows a
     * half-finished attempt managed to write are dropped first so the same
     * record cannot be stored twice.
     */
    public function requeue(Comparison $comparison): void
    {
        $comparison->results()->delete();

        $comparison->update([
            'status' => ComparisonStatus::Pending,
            'failure_reason' => null,
            'progress_phase' => null,
            'progress_current' => 0,
            'progress_total' => 0,
        ]);
    }

    /**
     * Record how far the run has got (G3), flushed only every
     * {@see self::PROGRESS_STEP} rows (and always on the last of a phase) so a
     * fast loop does not write one row per record.
     */
    private function reportProgress(Comparison $comparison, ComparisonPhase $phase, int $current, int $total): void
    {
        if ($current !== $total && $current % self::PROGRESS_STEP !== 0) {
            return;
        }

        $comparison->update([
            'progress_phase' => $phase,
            'progress_current' => $current,
            'progress_total' => $total,
        ]);
    }

    /**
     * Absolute path to an archived upload, for reading it back (the parser).
     */
    private function path(string $archivedPath): string
    {
        return $this->files->disk(self::DISK)->path($archivedPath);
    }

    private function name(ComparisonDraft $draft): string
    {
        return Str::limit("{$draft->old->name} vs {$draft->new->name}", 255, '');
    }

    private function storeResults(Comparison $comparison, ComparisonOutcome $outcome): void
    {
        $total = count($outcome->differences);

        if ($total > 0) {
            $this->reportProgress($comparison, ComparisonPhase::Storing, 0, $total);
        }

        $now = now();
        $chunk = [];
        $stored = 0;

        foreach ($outcome->differences as $difference) {
            $chunk[] = [
                'comparison_id' => $comparison->id,
                'record_key' => $difference->recordKey,
                'change_type' => $difference->changeType->value,
                'old_values' => $this->encode($difference->oldValues),
                'new_values' => $this->encode($difference->newValues),
                'changed_fields' => $difference->changedFields === null
                    ? null
                    : json_encode($difference->changedFields),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($chunk) === self::INSERT_CHUNK) {
                ComparisonResult::insert($chunk);
                $chunk = [];
                $stored += self::INSERT_CHUNK;
                $this->reportProgress($comparison, ComparisonPhase::Storing, $stored, $total);
            }
        }

        if ($chunk !== []) {
            ComparisonResult::insert($chunk);
            $stored += count($chunk);
            $this->reportProgress($comparison, ComparisonPhase::Storing, $stored, $total);
        }
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function encode(array $values): ?string
    {
        return $values === [] ? null : (json_encode($values) ?: null);
    }
}
