<?php

namespace App\Http\Controllers\Comparisons;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comparisons\RunComparisonRequest;
use App\Services\Changelith\ComparisonDraft;
use App\Services\Changelith\ComparisonDraftStore;
use App\Services\Changelith\ComparisonException;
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
     * Step 3 — run the comparison and store the result, then show it (B7).
     */
    public function store(RunComparisonRequest $request): RedirectResponse
    {
        $draft = $this->drafts->current();

        if (! $draft instanceof ComparisonDraft) {
            return redirect()->route('comparisons.create');
        }

        $identifier = (string) $request->string('identifier_column');
        $columns = $this->comparedColumns($request, $identifier);

        try {
            $comparison = $this->runner->run(
                $draft,
                $request->user(),
                $identifier,
                $columns,
                NormalizationOptions::fromArray($request->input('options', [])),
            );
        } catch (ComparisonException $exception) {
            // The identifier rule above should catch this first; if the files
            // changed underneath us, surface it on the form instead of a 500.
            return back()->withErrors(['identifier_column' => $exception->getMessage()]);
        }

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
