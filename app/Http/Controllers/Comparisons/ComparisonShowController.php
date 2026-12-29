<?php

namespace App\Http\Controllers\Comparisons;

use App\Enums\ChangeType;
use App\Http\Controllers\Controller;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Services\Changelith\ComparisonOutcomeBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonShowController extends Controller
{
    public function __construct(private readonly ComparisonOutcomeBuilder $builder) {}

    /**
     * Step 5/6 — the summary and the per-record results (B8–B10).
     *
     * Results can be filtered by change type and searched by identifier, and
     * are paginated so a large comparison never ships thousands of rows at once.
     */
    public function __invoke(Request $request, Comparison $comparison): Response
    {
        Gate::authorize('view', $comparison);

        $filters = [
            'change_type' => $this->changeTypeFilter($request),
            'search' => $request->string('search')->trim()->value() ?: null,
        ];

        $results = $comparison->results()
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

        return Inertia::render('Comparisons/Show', [
            'comparison' => [
                'id' => $comparison->id,
                'name' => $comparison->name,
                'identifier_column' => $comparison->identifier_column,
                'status' => $comparison->status,
                'comparison_options' => $comparison->comparison_options,
                'old_file_name' => $comparison->old_file_name,
                'new_file_name' => $comparison->new_file_name,
                'total_added' => $comparison->total_added,
                'total_removed' => $comparison->total_removed,
                'total_modified' => $comparison->total_modified,
                'total_unchanged' => $comparison->total_unchanged,
                'created_at' => $comparison->created_at?->toIso8601String(),
            ],
            'columns' => $this->builder->columns($comparison),
            'results' => $results,
            'filters' => $filters,
        ]);
    }

    private function changeTypeFilter(Request $request): ?string
    {
        $value = $request->string('change_type')->value();

        return in_array($value, array_column(ChangeType::cases(), 'value'), true) ? $value : null;
    }
}
