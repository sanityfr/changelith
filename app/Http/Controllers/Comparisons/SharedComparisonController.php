<?php

namespace App\Http\Controllers\Comparisons;

use App\Enums\ComparisonStatus;
use App\Http\Controllers\Controller;
use App\Models\Comparison;
use App\Services\Changelith\ComparisonExportService;
use App\Services\Changelith\ComparisonOutcomeBuilder;
use App\Services\Changelith\ComparisonPresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The public, read-only view of a shared comparison (G6).
 *
 * These two actions are the only comparison screens reachable without signing
 * in. They are not a policy check but a capability check: the request must
 * carry the exact unguessable token the owner minted, and a wrong or revoked
 * token is simply a 404. A visitor can read the results and download the CSV —
 * never edit, retry, share or delete anything.
 */
class SharedComparisonController extends Controller
{
    public function __construct(
        private readonly ComparisonPresenter $presenter,
        private readonly ComparisonOutcomeBuilder $builder,
        private readonly ComparisonExportService $exporter,
    ) {}

    /**
     * The shared results page: the same summary, columns and filters as the
     * owner's screen, minus everything only the owner should see.
     */
    public function show(Request $request, string $token): InertiaResponse
    {
        $comparison = $this->comparison($token);
        $filters = $this->presenter->filters($request);

        return Inertia::render('Comparisons/Shared', [
            'comparison' => $this->presenter->summary($comparison),
            'columns' => $this->presenter->columns($comparison),
            'results' => $this->presenter->results($comparison, $filters),
            'filters' => $filters,
            // Kept so the page can build its filter/pagination links and its
            // download URL without leaking anything else about the comparison.
            'share_token' => $token,
        ]);
    }

    /**
     * Download the shared results as a CSV report, identical to the owner's
     * export (B11) — the token stands in for the login the owner would use.
     */
    public function export(string $token): HttpResponse
    {
        $comparison = $this->comparison($token);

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
     * Resolve the token to a comparison, or abort: an unknown or revoked token
     * is indistinguishable from a URL that never existed.
     */
    private function comparison(string $token): Comparison
    {
        return Comparison::query()->where('share_token', $token)->firstOrFail();
    }
}
