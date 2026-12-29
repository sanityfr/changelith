<?php

namespace App\Services\Changelith;

use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Runs a staged comparison and stores the result (B7).
 *
 * Parsing and matching already live in their own services; this class only
 * coordinates them — parse the two drafts, compare, write one `comparisons`
 * row plus its `comparison_results`, and archive the uploads into a permanent
 * folder. Results are inserted in chunks (D4) so a large comparison never has
 * to hold one INSERT statement per row.
 */
final class ComparisonRunner
{
    /** How many result rows are inserted per statement. */
    private const INSERT_CHUNK = 500;

    public function __construct(
        private readonly CsvParserService $parser,
        private readonly ComparisonService $comparison,
        private readonly ComparisonDraftStore $drafts,
    ) {}

    /**
     * @param  list<string>  $columns  Columns to compare; an empty list compares none.
     *
     * @throws ComparisonException when the identifier column is missing, or its values are empty or repeated.
     */
    public function run(
        ComparisonDraft $draft,
        User $user,
        string $identifierColumn,
        array $columns,
        NormalizationOptions $options,
    ): Comparison {
        $old = $this->parser->parse($this->drafts->absolutePath($draft->old));
        $new = $this->parser->parse($this->drafts->absolutePath($draft->new));

        $outcome = $this->comparison->compare($old, $new, $identifierColumn, $options, $columns);

        $comparison = $user->comparisons()->create([
            'name' => $this->name($draft),
            'identifier_column' => $identifierColumn,
            'status' => 'completed',
            'comparison_options' => $options->toArray(),
            'old_file_name' => $draft->old->name,
            'old_file_path' => '',
            'new_file_name' => $draft->new->name,
            'new_file_path' => '',
            'total_added' => $outcome->summary->added,
            'total_removed' => $outcome->summary->removed,
            'total_modified' => $outcome->summary->modified,
            'total_unchanged' => $outcome->summary->unchanged,
        ]);

        $paths = $this->drafts->archive($draft, "comparisons/{$comparison->id}");
        $comparison->update(['old_file_path' => $paths['old'], 'new_file_path' => $paths['new']]);

        $this->storeResults($comparison, $outcome);

        // The uploads now live under the comparison; the draft is spent.
        $this->drafts->forget();

        return $comparison;
    }

    private function name(ComparisonDraft $draft): string
    {
        return Str::limit("{$draft->old->name} vs {$draft->new->name}", 255, '');
    }

    private function storeResults(Comparison $comparison, ComparisonOutcome $outcome): void
    {
        $now = now();
        $chunk = [];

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
            }
        }

        if ($chunk !== []) {
            ComparisonResult::insert($chunk);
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
