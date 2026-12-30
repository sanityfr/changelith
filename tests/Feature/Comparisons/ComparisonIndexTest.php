<?php

use App\Models\Comparison;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to the login screen', function () {
    $this->get(route('comparisons.index'))->assertRedirect(route('login'));
});

test('a user sees only their own comparisons, newest first', function () {
    $user = User::factory()->create();

    $older = Comparison::factory()->for($user)->create([
        'created_at' => now()->subDay(),
    ]);
    $newer = Comparison::factory()->for($user)->create([
        'created_at' => now(),
    ]);

    // Another user's comparison must not appear in this user's history.
    Comparison::factory()->create();

    $this->actingAs($user)
        ->get(route('comparisons.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Index')
            ->has('comparisons.data', 2)
            ->where('comparisons.total', 2)
            ->where('comparisons.data.0.id', $newer->id)
            ->where('comparisons.data.1.id', $older->id)
        );
});

test('the history is paginated', function () {
    $user = User::factory()->create();

    Comparison::factory()->count(15)->for($user)->create();

    $this->actingAs($user)
        ->get(route('comparisons.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('comparisons.data', 10)
            ->where('comparisons.total', 15)
            ->where('comparisons.last_page', 2)
        );
});
