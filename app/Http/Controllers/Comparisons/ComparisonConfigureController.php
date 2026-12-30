<?php

namespace App\Http\Controllers\Comparisons;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comparisons\RunComparisonRequest;
use App\Jobs\RunComparison;
use App\Services\Changelith\ComparisonDraft;
use App\Services\Changelith\ComparisonDraftStore;
use App\Services\Changelith\ComparisonPreviewService;
use App\Services\Changelith\ComparisonRunner;
use App\Services\Changelith\CsvParseException;
use App\Services\Changelith\NormalizationOptions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonConfigureController extends Controller
{
    public function __construct(
        private readonly ComparisonDraftStore $drafts,
        private readonly ComparisonPreviewService $preview,
        private readonly ComparisonRunner $runner,
    ) {}

    /**
     * Step 2 — preview the staged files and choose how to compare them (B3–B5).
     */
    public function show(): Response|RedirectResponse
    {
        $draft = $this->drafts->current();

        if ($draft === null) {
            return redirect()->route('comparisons.create');
        }

        try {
            $preview = $this->preview->build(
                $draft->old,
                $this->drafts->absolutePath($draft->old),
                $draft->new,
                $this->drafts->absolutePath($draft->new),
            );
        } catch (CsvParseException) {
            // The staged files have gone (cleared storage, expired session):
            // start the wizard over rather than showing a broken preview.
            $this->drafts->forget();

            return redirect()->route('comparisons.create');
        }

        return Inertia::render('Comparisons/Configure', [
            'draft' => $draft->toFrontendArray(),
            'preview' => $preview,
        ]);
    }

    /**
     * Step 3 — queue the comparison and go straight to its results (B7, G1).
     *
     * The identifier rules are enforced by {@see RunComparisonRequest} before
     * this runs, so a misconfigured comparison is still rejected on the form;
     * everything expensive happens in the worker instead.
     */
    public function store(RunComparisonRequest $request): RedirectResponse
    {
        $draft = $this->drafts->current();

        if (! $draft instanceof ComparisonDraft) {
            return redirect()->route('comparisons.create');
        }

        $identifier = (string) $request->string('identifier_column');

        $comparison = $this->runner->start(
            $draft,
            $request->user(),
            $identifier,
            $this->comparedColumns($request, $identifier),
            NormalizationOptions::fromArray($request->input('options', [])),
        );

        RunComparison::dispatch($comparison);

        return redirect()->route('comparisons.show', $comparison);
    }

    /**
     * The columns to compare, with the identifier column removed.
     *
     * @return list<string>
     */
    private function comparedColumns(RunComparisonRequest $request, string $identifier): array
    {
        $columns = (array) $request->input('columns', []);

        return array_values(array_filter(
            array_map(fn (mixed $column): string => (string) $column, $columns),
            fn (string $column): bool => $column !== $identifier,
        ));
    }
}
