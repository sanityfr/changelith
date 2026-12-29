<?php

namespace App\Http\Controllers\Comparisons;

use App\Http\Controllers\Controller;
use App\Models\Comparison;
use App\Services\Changelith\ComparisonExportService;
use App\Services\Changelith\ComparisonOutcomeBuilder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ComparisonExportController extends Controller
{
    public function __construct(
        private readonly ComparisonOutcomeBuilder $builder,
        private readonly ComparisonExportService $exporter,
    ) {}

    /**
     * Download the comparison's results as a CSV report (B11).
     *
     * The report is rebuilt from the stored results, so it is identical whether
     * the user exports right after running or reopens the comparison later.
     */
    public function __invoke(Comparison $comparison): Response
    {
        Gate::authorize('view', $comparison);

        $outcome = $this->builder->build($comparison);
        $csv = $this->exporter->export($outcome, $comparison->identifier_column);

        $filename = (Str::slug($comparison->name) ?: 'changelith').'-comparison.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
