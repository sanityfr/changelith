<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MarketingController extends Controller
{
    /**
     * The public landing page — the first thing a visitor sees.
     *
     * A signed-in visitor is sent straight to their dashboard instead: they
     * already have an account, so the pitch is not what they came for.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Marketing/Home');
    }
}
