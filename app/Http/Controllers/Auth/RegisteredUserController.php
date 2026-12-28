<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration screen.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Create the user, sign them in, and send them to the dashboard.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        // The User model casts "password" to "hashed", so the plain value
        // provided here is hashed on assignment — never store it raw.
        $user = User::create($request->validated());

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
