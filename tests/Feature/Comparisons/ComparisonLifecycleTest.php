<?php

use App\Enums\ComparisonStatus;
use App\Jobs\RunComparison;
use App\Models\Comparison;
use App\Models\User;
use App\Services\Changelith\ComparisonRunner;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Upload and stage a draft through the real upload endpoint.
 */
function stageQueuedDraft(TestCase $test, string $old, string $new): void
{
    $test->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', $old),
        'new_file' => fakeCsvUpload('new.csv', $new),
    ])->assertRedirect(route('comparisons.configure'));
}

/**
 * Stage two files and run the comparison, without letting the job execute.
 */
function queueComparison(TestCase $test): Comparison
{
    Queue::fake();

    $test->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['name'],
        'options' => [],
    ])->assertRedirect(route('comparisons.show', Comparison::sole()));

    return Comparison::sole();
}

test('running a comparison queues the work and leaves it pending', function () {
    $this->actingAs(User::factory()->create());

    stageQueuedDraft($this, "id,name\n1,Alice\n", "id,name\n1,Alicia\n");

    $comparison = queueComparison($this);

    expect($comparison->status)->toBe(ComparisonStatus::Pending)
        ->and($comparison->compared_columns)->toBe(['name'])
        ->and($comparison->results()->count())->toBe(0);

    // The uploads are archived up front so the worker only has to read them.
    Storage::disk('local')->assertExists($comparison->old_file_path);
    Storage::disk('local')->assertExists($comparison->new_file_path);

    Queue::assertPushed(
        RunComparison::class,
        fn (RunComparison $job): bool => $job->comparison->is($comparison),
    );
});

test('the job marks the comparison processing before completing it', function () {
    $comparison = Comparison::factory()->create([
        'status' => ComparisonStatus::Pending,
        'identifier_column' => 'id',
        'compared_columns' => ['name'],
        'old_file_path' => 'comparisons/lifecycle-old.csv',
        'new_file_path' => 'comparisons/lifecycle-new.csv',
    ]);

    Storage::disk('local')->put('comparisons/lifecycle-old.csv', "id,name\n1,Alice\n");
    Storage::disk('local')->put('comparisons/lifecycle-new.csv', "id,name\n1,Alicia\n");

    $statuses = [];

    Comparison::updated(function (Comparison $updated) use (&$statuses): void {
        $statuses[] = $updated->status;
    });

    (new RunComparison($comparison))->handle(app(ComparisonRunner::class));

    expect($statuses)->toBe([
        ComparisonStatus::Processing,
        ComparisonStatus::Completed,
    ]);
});

test('the worker completes a queued comparison and stores its results', function () {
    $this->actingAs(User::factory()->create());

    stageQueuedDraft($this, "id,name\n1,Alice\n2,Bob\n", "id,name\n1,Alicia\n3,Carol\n");

    $comparison = queueComparison($this);

    (new RunComparison($comparison))->handle(app(ComparisonRunner::class));

    $comparison->refresh();

    expect($comparison->status)->toBe(ComparisonStatus::Completed)
        ->and($comparison->failure_reason)->toBeNull()
        ->and($comparison->total_modified)->toBe(1)
        ->and($comparison->total_removed)->toBe(1)
        ->and($comparison->total_added)->toBe(1)
        ->and($comparison->results()->count())->toBe(3);
});

test('an upload that disappears before the worker reads it fails the comparison', function () {
    $this->actingAs(User::factory()->create());

    stageQueuedDraft($this, "id,name\n1,Alice\n", "id,name\n1,Alicia\n");

    $comparison = queueComparison($this);

    Storage::disk('local')->delete($comparison->new_file_path);

    (new RunComparison($comparison))->handle(app(ComparisonRunner::class));

    $comparison->refresh();

    expect($comparison->status)->toBe(ComparisonStatus::Failed)
        ->and($comparison->failure_reason)->toBeString()->not->toBe('')
        ->and($comparison->results()->count())->toBe(0);
});

test('a job that exhausts its attempts fails with a generic reason', function () {
    $comparison = Comparison::factory()->create(['status' => ComparisonStatus::Processing]);

    (new RunComparison($comparison))->failed(new RuntimeException('worker died'));

    $comparison->refresh();

    expect($comparison->status)->toBe(ComparisonStatus::Failed)
        ->and($comparison->failure_reason)
        ->toBe('The comparison could not be completed. Please try again.');
});

test('a queued comparison can be deleted before it has run', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    stageQueuedDraft($this, "id,name\n1,Alice\n", "id,name\n1,Alicia\n");

    $comparison = queueComparison($this);

    $this->delete(route('comparisons.destroy', $comparison))
        ->assertRedirect(route('comparisons.index'));

    expect(Comparison::count())->toBe(0);
});
