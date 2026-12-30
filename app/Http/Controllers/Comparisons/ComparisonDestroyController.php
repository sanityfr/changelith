<?php

namespace App\Http\Controllers\Comparisons;

use App\Http\Controllers\Controller;
use App\Models\Comparison;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ComparisonDestroyController extends Controller
{
    /**
     * Delete a comparison (P6): its archived uploads, its stored results
     * (cascade) and the comparison row itself. Only the owner may do this.
     */
    public function __invoke(Comparison $comparison): RedirectResponse
    {
        Gate::authorize('delete', $comparison);

        Storage::disk('local')->deleteDirectory("comparisons/{$comparison->id}");

        $comparison->delete();

        return redirect()
            ->route('comparisons.index')
            ->with('success', 'Comparison deleted.');
    }
}
