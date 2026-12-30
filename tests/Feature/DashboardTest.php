<?php

use App\Models\Comparison;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to the login screen', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the dashboard starts empty for a new user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.comparisons', 0)
            ->where('stats.records', 0)
            ->has('recent', 0)
        );
});

test('the dashboard aggregates the user\'s comparisons', function () {
    $user = User::factory()->create();

    Comparison::factory()->for($user)->create([
        'total_added' => 2,
        'total_removed' => 1,
        'total_modified' => 3,
        'total_unchanged' => 4,
    ]);

    Comparison::factory()->for($user)->create([
        'total_added' => 5,
        'total_removed' => 0,
        'total_modified' => 0,
        'total_unchanged' => 5,
    ]);

    // Another user's totals must never leak into this user's dashboard.
    Comparison::factory()->create(['total_added' => 99]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.comparisons', 2)
            ->where('stats.records', 20)
            ->where('stats.added', 7)
            ->where('stats.removed', 1)
            ->where('stats.modified', 3)
            ->where('stats.unchanged', 9)
            ->has('recent', 2)
        );
});

test('the dashboard lists only the five most recent comparisons', function () {
    $user = User::factory()->create();

    Comparison::factory()->count(7)->for($user)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent', 5)
            ->has('recent.0', fn (Assert $row) => $row
                ->hasAll([
                    'id',
                    'name',
                    'identifier_column',
                    'status',
                    'old_file_name',
                    'new_file_name',
                    'total_added',
                    'total_removed',
                    'total_modified',
                    'total_unchanged',
                    'created_at',
                ])
            )
        );
});
