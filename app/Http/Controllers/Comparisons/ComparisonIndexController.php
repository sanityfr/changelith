<?php

namespace App\Http\Controllers\Comparisons;

use App\Http\Controllers\Controller;
use App\Models\Comparison;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonIndexController extends Controller
{
    /**
     * The user's comparison history (P6): every comparison they have run,
     * newest first, paginated, each linking through to its stored results.
     */
    public function __invoke(Request $request): Response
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
}
