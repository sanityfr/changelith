<?php

use App\Enums\ComparisonStatus;
use App\Jobs\RunComparison;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * A failed comparison whose archived uploads are still stored.
 */
function failedComparison(User $user): Comparison
{
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Failed,
        'failure_reason' => 'The old file could not be read.',
        'old_file_path' => 'comparisons/retry-old.csv',
        'new_file_path' => 'comparisons/retry-new.csv',
    ]);

    Storage::disk('local')->put($comparison->old_file_path, "id,name\n1,Alice\n");
    Storage::disk('local')->put($comparison->new_file_path, "id,name\n1,Alicia\n");

    return $comparison;
}

test('a failed comparison can be queued again', function () {
    Queue::fake();

    $user = User::factory()->create();
    $comparison = failedComparison($user);

    $this->actingAs($user)
        ->post(route('comparisons.retry', $comparison))
        ->assertRedirect(route('comparisons.show', $comparison))
        ->assertSessionHas('success', 'Comparison queued again.');

    $comparison->refresh();

    expect($comparison->status)->toBe(ComparisonStatus::Pending)
        ->and($comparison->failure_reason)->toBeNull();

    Queue::assertPushed(
        RunComparison::class,
        fn (RunComparison $job): bool => $job->comparison->is($comparison),
    );
});

test('a retry starts from a clean slate', function () {
    Queue::fake();

    $user = User::factory()->create();
    $comparison = failedComparison($user);

    // Whatever a half-finished attempt wrote is dropped, so the retry cannot
    // store the same record twice.
    ComparisonResult::factory()->for($comparison)->create();

    $this->actingAs($user)->post(route('comparisons.retry', $comparison));

    expect($comparison->fresh()->results()->count())->toBe(0);
});

test('a comparison that did not fail cannot be retried', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create([
        'status' => ComparisonStatus::Completed,
    ]);

    $this->actingAs($user)
        ->post(route('comparisons.retry', $comparison))
        ->assertStatus(409);
});

test('another user cannot retry a comparison', function () {
    $comparison = Comparison::factory()->create([
        'status' => ComparisonStatus::Failed,
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('comparisons.retry', $comparison))
        ->assertForbidden();
});

test('a retry is refused once the uploads have been cleaned up', function () {
    Queue::fake();

    $user = User::factory()->create();
    $comparison = failedComparison($user);

    Storage::disk('local')->delete([$comparison->old_file_path, $comparison->new_file_path]);

    $this->actingAs($user)
        ->from(route('comparisons.show', $comparison))
        ->post(route('comparisons.retry', $comparison))
        ->assertRedirect(route('comparisons.show', $comparison))
        ->assertSessionHas('error');

    expect($comparison->fresh()->status)->toBe(ComparisonStatus::Failed);

    Queue::assertNothingPushed();
});
