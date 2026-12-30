<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see the marketing landing page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Marketing/Home'));
});

test('authenticated users are redirected from the home page to the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
