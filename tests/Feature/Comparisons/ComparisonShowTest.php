<?php

use App\Enums\ComparisonPhase;
use App\Enums\ComparisonStatus;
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

test('a queued comparison is shown with its status and no results', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Pending,
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.show', $comparison))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Show')
            ->where('comparison.status', 'pending')
            ->where('comparison.failure_reason', null)
            ->has('results.data', 0)
        );
});

test('a failed comparison is shown with the reason it failed', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Failed,
        'failure_reason' => 'The old file could not be read.',
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.show', $comparison))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Show')
            ->where('comparison.status', 'failed')
            ->where('comparison.failure_reason', 'The old file could not be read.')
        );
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

test('an in-progress comparison is shown with its real progress counts', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Processing,
        'progress_phase' => ComparisonPhase::Comparing,
        'progress_current' => 500,
        'progress_total' => 1200,
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.show', $comparison))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Show')
            ->where('comparison.progress_phase', 'comparing')
            ->where('comparison.progress_current', 500)
            ->where('comparison.progress_total', 1200)
        );
});

test('a settled comparison reports no progress', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Completed,
    ]);

    $this->actingAs($user)
        ->get(route('comparisons.show', $comparison))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('comparison.progress_phase', null)
            ->where('comparison.progress_current', 0)
            ->where('comparison.progress_total', 0)
        );
});
