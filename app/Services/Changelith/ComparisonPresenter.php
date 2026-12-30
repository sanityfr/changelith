<?php

namespace App\Services\Changelith;

use App\Enums\ChangeType;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Builds the payload the results screens render (G6).
 *
 * The owner's private results screen and the public shared page show the very
 * same summary, columns and filtered results, so that shape lives here once
 * rather than being repeated — and falling out of step — in two controllers.
 * Owner-only run state (progress, failure reason, the share token) is layered
 * on by the owner's controller and never reaches a public visitor.
 */
final class ComparisonPresenter
{
    public function __construct(private readonly ComparisonOutcomeBuilder $builder) {}

    /**
     * The summary block: what was compared, and the per-change totals.
     *
     * @return array<string, mixed>
     */
    public function summary(Comparison $comparison): array
    {
        return [
            'id' => $comparison->id,
            'name' => $comparison->name,
            'identifier_column' => $comparison->identifier_column,
            'status' => $comparison->status->value,
            'compared_columns' => $comparison->compared_columns,
            'comparison_options' => $comparison->comparison_options,
            'old_file_name' => $comparison->old_file_name,
            'new_file_name' => $comparison->new_file_name,
            'total_added' => $comparison->total_added,
            'total_removed' => $comparison->total_removed,
            'total_modified' => $comparison->total_modified,
            'total_unchanged' => $comparison->total_unchanged,
            'created_at' => $comparison->created_at?->toIso8601String(),
        ];
    }

    /**
     * The filtered, paginated result rows for one page of the results table.
     *
     * @param  array{change_type: ?string, search: ?string}  $filters
     * @return LengthAwarePaginator<int, array{
     *     id: int,
     *     record_key: string,
     *     change_type: string,
     *     old_values: array<string, string|null>|null,
     *     new_values: array<string, string|null>|null,
     *     changed_fields: array<int, string>|null
     * }>
     */
    public function results(Comparison $comparison, array $filters): LengthAwarePaginator
    {
        return $comparison->results()
            ->when(
                $filters['change_type'],
                fn ($query, string $type) => $query->where('change_type', $type),
            )
            ->when(
                $filters['search'],
                fn ($query, string $term) => $query->where('record_key', 'like', "%{$term}%"),
            )
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ComparisonResult $result): array => [
                'id' => $result->id,
                'record_key' => $result->record_key,
                'change_type' => $result->change_type->value,
                'old_values' => $result->old_values,
                'new_values' => $result->new_values,
                'changed_fields' => $result->changed_fields,
            ]);
    }

    /**
     * The columns the comparison covered, in the order the engine wrote them.
     *
     * @return list<string>
     */
    public function columns(Comparison $comparison): array
    {
        return $this->builder->columns($comparison);
    }

    /**
     * Read the active change-type and search filters off the current request.
     *
     * @return array{change_type: ?string, search: ?string}
     */
    public function filters(Request $request): array
    {
        return [
            'change_type' => $this->changeTypeFilter($request),
            'search' => $request->string('search')->trim()->value() ?: null,
        ];
    }

    private function changeTypeFilter(Request $request): ?string
    {
        $value = $request->string('change_type')->value();

        return in_array($value, array_column(ChangeType::cases(), 'value'), true) ? $value : null;
    }
}
