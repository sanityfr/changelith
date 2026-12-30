<?php

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Models\User;
use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Upload and stage a draft through the real upload endpoint.
 */
function stageDraft(TestCase $test, string $old, string $new): void
{
    $test->post(route('comparisons.store'), [
        'old_file' => fakeCsvUpload('old.csv', $old),
        'new_file' => fakeCsvUpload('new.csv', $new),
    ])->assertRedirect(route('comparisons.configure'));
}

test('guests are sent to the login screen', function () {
    $this->post(route('comparisons.run'))->assertRedirect(route('login'));
});

test('running a comparison stores the results, archives the files and shows them', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    stageDraft($this, "id,name\n1,Alice\n2,Bob\n", "id,name\n1,Alicia\n3,Carol\n");

    $response = $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['name'],
        'options' => [],
    ]);

    $comparison = Comparison::sole();

    expect($comparison->user_id)->toBe($user->id)
        ->and($comparison->status)->toBe(ComparisonStatus::Completed)
        ->and($comparison->identifier_column)->toBe('id')
        ->and($comparison->total_modified)->toBe(1)
        ->and($comparison->total_removed)->toBe(1)
        ->and($comparison->total_added)->toBe(1)
        ->and($comparison->total_unchanged)->toBe(0)
        ->and($comparison->old_file_name)->toBe('old.csv');

    $response->assertRedirect(route('comparisons.show', $comparison));

    expect($comparison->results()->count())->toBe(3);
    Storage::disk('local')->assertExists($comparison->old_file_path);
    Storage::disk('local')->assertExists($comparison->new_file_path);

    // The staged draft is spent once the comparison exists.
    expect(session(ComparisonDraftStore::SESSION_KEY))->toBeNull();
});

test('only the chosen columns are compared', function () {
    $this->actingAs(User::factory()->create());

    stageDraft($this, "id,name,age\n1,Alice,30\n", "id,name,age\n1,Alice,31\n");

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['name'],
        'options' => [],
    ])->assertRedirect();

    // Age changed but was not selected, so the record reads as unchanged.
    expect(Comparison::sole()->total_unchanged)->toBe(1)
        ->and(Comparison::sole()->total_modified)->toBe(0);
});

test('normalization options decide when cells are equal', function () {
    $this->actingAs(User::factory()->create());

    stageDraft($this, "id,amount\n1,\"1,000\"\n", "id,amount\n1,1000\n");

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['amount'],
        'options' => ['normalize_numbers' => true],
    ])->assertRedirect();

    expect(Comparison::sole()->total_unchanged)->toBe(1);
});

test('an identifier column that is not in both files is rejected', function () {
    $this->actingAs(User::factory()->create());

    stageDraft($this, "id,name\n1,Alice\n", "id,name\n1,Alicia\n");

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'missing',
        'columns' => ['name'],
        'options' => [],
    ])->assertSessionHasErrors('identifier_column');

    expect(Comparison::count())->toBe(0);
});

test('duplicate identifiers are rejected with the offending values', function () {
    $this->actingAs(User::factory()->create());

    stageDraft($this, "id,name\n1,Alice\n1,Bob\n", "id,name\n1,Alice\n");

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['name'],
        'options' => [],
    ])->assertSessionHasErrors('identifier_column');

    expect(Comparison::count())->toBe(0);
});

test('empty identifiers are rejected', function () {
    $this->actingAs(User::factory()->create());

    stageDraft($this, "id,name\n,Alice\n", "id,name\n1,Alice\n");

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => ['name'],
        'options' => [],
    ])->assertSessionHasErrors('identifier_column');

    expect(Comparison::count())->toBe(0);
});

test('running without a staged draft returns to upload', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('comparisons.run'), [
        'identifier_column' => 'id',
        'columns' => [],
        'options' => [],
    ])->assertRedirect(route('comparisons.create'));

    expect(Comparison::count())->toBe(0);
});
