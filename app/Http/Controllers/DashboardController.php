<?php

namespace App\Http\Controllers;

use App\Models\Comparison;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * The signed-in user's overview: how much they have compared, and their
     * most recent comparisons (A6) — or an empty state if they have none (A7).
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $totals = $user->comparisons()
            ->selectRaw('COUNT(*) as comparisons')
            ->selectRaw('COALESCE(SUM(total_added + total_removed + total_modified + total_unchanged), 0) as records')
            ->selectRaw('COALESCE(SUM(total_added), 0) as added')
            ->selectRaw('COALESCE(SUM(total_removed), 0) as removed')
            ->selectRaw('COALESCE(SUM(total_modified), 0) as modified')
            ->selectRaw('COALESCE(SUM(total_unchanged), 0) as unchanged')
            ->first()
            ?->toArray() ?? [];

        $recent = $user->comparisons()
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Comparison $comparison): array => $comparison->toListPayload())
            ->all();

        return Inertia::render('Dashboard', [
            'stats' => [
                'comparisons' => (int) ($totals['comparisons'] ?? 0),
                'records' => (int) ($totals['records'] ?? 0),
                'added' => (int) ($totals['added'] ?? 0),
                'removed' => (int) ($totals['removed'] ?? 0),
                'modified' => (int) ($totals['modified'] ?? 0),
                'unchanged' => (int) ($totals['unchanged'] ?? 0),
            ],
            'recent' => $recent,
        ]);
    }
}
