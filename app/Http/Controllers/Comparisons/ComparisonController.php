<?php

namespace App\Http\Controllers\Comparisons;

use App\Enums\ChangeType;
use App\Enums\ComparisonStatus;
use App\Http\Controllers\Controller;
use App\Jobs\RunComparison;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use App\Services\Changelith\ComparisonExportService;
use App\Services\Changelith\ComparisonOutcomeBuilder;
use App\Services\Changelith\ComparisonRunner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The stored-comparison screens: history, results, delete and export.
 *
 * The upload/configure/run wizard stays in its own controllers (it is a
 * separate, stateful flow); these four actions all operate on an existing
 * `Comparison` and share the same collaborators.
 */
class ComparisonController extends Controller
{
    public function __construct(
        private readonly ComparisonOutcomeBuilder $builder,
        private readonly ComparisonExportService $exporter,
    ) {}

    /**
     * The user's comparison history (P6): every comparison they have run,
     * newest first, paginated, each linking through to its stored results.
     */
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $comparisons = $user->comparisons()
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Comparison $comparison): array => $comparison->toListPayload());

        return Inertia::render('Comparisons/Index', [
            'comparisons' => $comparisons,
        ]);
    }

    /**
     * Step 5/6 — the summary and the per-record results (B8–B10).
     *
     * Results can be filtered by change type and searched by identifier, and
     * are paginated so a large comparison never ships thousands of rows at once.
     */
    public function show(Request $request, Comparison $comparison): InertiaResponse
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
                'status' => $comparison->status->value,
                'failure_reason' => $comparison->failure_reason,
                'progress_phase' => $comparison->progress_phase?->value,
                'progress_current' => $comparison->progress_current,
                'progress_total' => $comparison->progress_total,
                'compared_columns' => $comparison->compared_columns,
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

    /**
     * Delete a comparison (P6): its archived uploads, its stored results
     * (cascade) and the comparison row itself. Only the owner may do this.
     */
    public function destroy(Comparison $comparison): RedirectResponse
    {
        Gate::authorize('delete', $comparison);

        Storage::disk('local')->deleteDirectory("comparisons/{$comparison->id}");

        $comparison->delete();

        return redirect()
            ->route('comparisons.index')
            ->with('success', 'Comparison deleted.');
    }

    /**
     * Download the comparison's results as a CSV report (B11).
     *
     * The report is rebuilt from the stored results, so it is identical whether
     * the user exports right after running or reopens the comparison later.
     */
    public function export(Comparison $comparison): HttpResponse
    {
        Gate::authorize('view', $comparison);

        // A queued comparison has nothing to export until its worker finishes.
        abort_unless(
            $comparison->status === ComparisonStatus::Completed,
            409,
            'This comparison has not finished yet.',
        );

        $outcome = $this->builder->build($comparison);
        $csv = $this->exporter->export($outcome, $comparison->identifier_column);

        $filename = (Str::slug($comparison->name) ?: 'changelith').'-comparison.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Run a failed comparison again (G2).
     *
     * The archived uploads and the chosen configuration are both still stored,
     * so a retry is a single click rather than a new upload — unless the
     * scheduled cleanup has already removed the files, in which case the user
     * is told to upload them again.
     */
    public function retry(Comparison $comparison, ComparisonRunner $runner): RedirectResponse
    {
        Gate::authorize('view', $comparison);

        abort_unless(
            $comparison->status === ComparisonStatus::Failed,
            409,
            'Only a comparison that failed can be run again.',
        );

        if (! $runner->uploadsExist($comparison)) {
            return back()->with(
                'error',
                'The uploaded files for this comparison are no longer stored. Start a new comparison and upload them again.',
            );
        }

        $runner->requeue($comparison);

        RunComparison::dispatch($comparison);

        return redirect()
            ->route('comparisons.show', $comparison)
            ->with('success', 'Comparison queued again.');
    }

    private function changeTypeFilter(Request $request): ?string
    {
        $value = $request->string('change_type')->value();

        return in_array($value, array_column(ChangeType::cases(), 'value'), true) ? $value : null;
    }
}
