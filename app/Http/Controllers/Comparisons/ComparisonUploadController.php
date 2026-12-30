<?php

namespace App\Http\Controllers\Comparisons;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comparisons\StoreComparisonUploadRequest;
use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonUploadController extends Controller
{
    public function __construct(private readonly ComparisonDraftStore $drafts) {}

    /**
     * Show the form to upload two CSV files to compare.
     */
    public function create(): Response
    {
        return Inertia::render('Comparisons/Create');
    }

    /**
     * Validate the uploads, stage them privately, and move on to configuration.
     */
    public function store(StoreComparisonUploadRequest $request): RedirectResponse
    {
        /** @var UploadedFile $old */
        $old = $request->file('old_file');
        /** @var UploadedFile $new */
        $new = $request->file('new_file');

        // A fresh upload replaces any earlier draft, so nothing is left behind.
        $this->drafts->forget();

        $this->drafts->put($this->drafts->store($old, $new));

        return redirect()->route('comparisons.configure');
    }
}
