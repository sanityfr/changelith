<?php

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to the login screen when sharing', function () {
    $comparison = Comparison::factory()->create();

    $this->post(route('comparisons.share', $comparison))
        ->assertRedirect(route('login'));

    expect($comparison->refresh()->share_token)->toBeNull();
});

test('the owner creates a share link', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    $this->actingAs($user)
        ->from(route('comparisons.show', $comparison))
        ->post(route('comparisons.share', $comparison))
        ->assertRedirect(route('comparisons.show', $comparison))
        ->assertSessionHas('success', 'Share link created.');

    expect($comparison->refresh()->share_token)->not->toBeNull();
});

test('creating a share link twice keeps the same token', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    $this->actingAs($user)->post(route('comparisons.share', $comparison));
    $token = $comparison->refresh()->share_token;

    $this->actingAs($user)->post(route('comparisons.share', $comparison));

    expect($comparison->refresh()->share_token)->toBe($token);
});

test('a comparison that has not finished cannot be shared', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('comparisons.share', $comparison))
        ->assertStatus(409);

    expect($comparison->refresh()->share_token)->toBeNull();
});

test('another user cannot share a comparison', function () {
    $comparison = Comparison::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('comparisons.share', $comparison))
        ->assertForbidden();

    expect($comparison->refresh()->share_token)->toBeNull();
});

test('the owner revokes a share link', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->shared()->create();

    $this->actingAs($user)
        ->from(route('comparisons.show', $comparison))
        ->delete(route('comparisons.unshare', $comparison))
        ->assertRedirect(route('comparisons.show', $comparison))
        ->assertSessionHas('success', 'Share link revoked.');

    expect($comparison->refresh()->share_token)->toBeNull();
});

test('another user cannot revoke a share link', function () {
    $comparison = Comparison::factory()->shared()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('comparisons.unshare', $comparison))
        ->assertForbidden();

    expect($comparison->refresh()->share_token)->toBe('share-token');
});

test('a guest can view a shared comparison', function () {
    $comparison = Comparison::factory()->shared('public-token')->create([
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

    $this->get(route('comparisons.shared', 'public-token'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Shared')
            ->where('comparison.id', $comparison->id)
            ->where('share_token', 'public-token')
            ->where('columns', ['name'])
            ->has('results.data', 1)
            ->where('results.data.0.record_key', '1')
            ->where('results.data.0.change_type', 'modified')
        );
});

test('the shared page can be filtered and searched without signing in', function () {
    $comparison = Comparison::factory()->shared('public-token')->create();

    ComparisonResult::factory()->for($comparison)->added()->create(['record_key' => 'alpha']);
    ComparisonResult::factory()->for($comparison)->removed()->create(['record_key' => 'beta']);

    $this->get(route('comparisons.shared', ['token' => 'public-token', 'change_type' => 'added']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('results.data', 1)
            ->where('results.data.0.change_type', 'added')
            ->where('filters.change_type', 'added')
        );

    $this->get(route('comparisons.shared', ['token' => 'public-token', 'search' => 'beta']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('results.data', 1)
            ->where('results.data.0.record_key', 'beta')
        );
});

test('a shared comparison never exposes owner-only fields', function () {
    Comparison::factory()->shared()->create([
        'status' => ComparisonStatus::Completed,
        'failure_reason' => 'The old file could not be read.',
    ]);

    $this->get(route('comparisons.shared', 'share-token'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Comparisons/Shared')
            ->missing('comparison.failure_reason')
            ->missing('comparison.progress_phase')
        );
});

test('an unknown share token has no public page', function () {
    $this->get(route('comparisons.shared', 'no-such-token'))->assertNotFound();
});

test('a revoked share link stops working', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->shared('public-token')->create();

    $this->actingAs($user)->delete(route('comparisons.unshare', $comparison));

    $this->get(route('comparisons.shared', 'public-token'))->assertNotFound();
});

test('a guest downloads a shared comparison as CSV', function () {
    $comparison = Comparison::factory()->shared('public-token')->create([
        'name' => 'Users v1 vs v2',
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

    $response = $this->get(route('comparisons.shared.export', 'public-token'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader(
            'Content-Disposition',
            'attachment; filename="users-v1-vs-v2-comparison.csv"',
        );

    expect($response->getContent())
        ->toContain('name (old)')
        ->toContain('Alice')
        ->toContain('Alicia');
});

test('an unknown token cannot be downloaded', function () {
    $this->get(route('comparisons.shared.export', 'no-such-token'))->assertNotFound();
});

test('the public share routes are rate limited', function () {
    Comparison::factory()->shared('public-token')->create();

    // 60 requests a minute per IP are allowed (H1); the 61st is refused before
    // it reaches the controller, and the download shares the same bucket.
    for ($request = 0; $request < 60; $request++) {
        $this->get(route('comparisons.shared', 'public-token'))->assertOk();
    }

    $this->get(route('comparisons.shared', 'public-token'))->assertStatus(429);
    $this->get(route('comparisons.shared.export', 'public-token'))->assertStatus(429);
});
