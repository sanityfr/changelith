<?php

use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to the login screen', function () {
    $comparison = Comparison::factory()->create();

    $this->get(route('comparisons.show', $comparison))->assertRedirect(route('login'));
});

test('the owner can view the results', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'identifier_column' => 'id',
        'total_modified' => 1,
    ]);

    ComparisonResult::factory()->for($comparison)->create([
        'record_key' => '1',
        'change_type' => 'modified',
        'old_values' => ['name' => 'Alice'],
        'new_values' => ['name' => 'Alicia'],
        'changed_fields' => ['name'],
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.show', $comparison))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Show')
            ->where('comparison.id', $comparison->id)
            ->where('columns', ['name'])
            ->has('results.data', 1)
            ->where('results.data.0.record_key', '1')
            ->where('results.data.0.change_type', 'modified')
            ->where('results.data.0.changed_fields', ['name'])
        );
});

test('another user cannot view the results', function () {
    $comparison = Comparison::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('comparisons.show', $comparison))
        ->assertForbidden();
});

test('results can be filtered by change type', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    ComparisonResult::factory()->for($comparison)->added()->create(['record_key' => 'a']);
    ComparisonResult::factory()->for($comparison)->removed()->create(['record_key' => 'b']);

    $this->actingAs($user)
        ->get(route('comparisons.show', ['comparison' => $comparison, 'change_type' => 'added']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('results.data', 1)
            ->where('results.data.0.change_type', 'added')
            ->where('filters.change_type', 'added')
        );
});

test('results can be searched by identifier', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    ComparisonResult::factory()->for($comparison)->create(['record_key' => 'alpha-1']);
    ComparisonResult::factory()->for($comparison)->create(['record_key' => 'beta-2']);

    $this->actingAs($user)
        ->get(route('comparisons.show', ['comparison' => $comparison, 'search' => 'alpha']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('results.data', 1)
            ->where('results.data.0.record_key', 'alpha-1')
        );
});

test('results are paginated', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    ComparisonResult::factory()->count(30)->for($comparison)->create();

    $this->actingAs($user)
        ->get(route('comparisons.show', $comparison))
        ->assertInertia(fn (Assert $page) => $page
            ->has('results.data', 25)
            ->where('results.total', 30)
            ->where('results.last_page', 2)
        );
});
