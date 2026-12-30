<?php

use App\Enums\ChangeType;
use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Models\ComparisonResult;
use App\Models\User;
use Illuminate\Database\QueryException;

test('a comparison belongs to a user', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();

    expect($comparison->user->is($user))->toBeTrue()
        ->and($user->comparisons)->toHaveCount(1);
});

test('the lifecycle columns are cast and listed', function () {
    $comparison = Comparison::factory()->create([
        'status' => ComparisonStatus::Failed,
        'failure_reason' => 'The old file could not be read.',
        'compared_columns' => ['name', 'age'],
    ])->fresh();

    expect($comparison->status)->toBe(ComparisonStatus::Failed)
        ->and($comparison->failure_reason)->toBe('The old file could not be read.')
        ->and($comparison->compared_columns)->toBe(['name', 'age'])
        ->and($comparison->toListPayload()['status'])->toBe('failed');
});

test('a comparison has many results and casts the change type', function () {
    $comparison = Comparison::factory()->create();
    ComparisonResult::factory()->for($comparison)->added()->create();

    $result = $comparison->results()->first();

    expect($comparison->results)->toHaveCount(1)
        ->and($result->change_type)->toBe(ChangeType::Added);
});

test('comparison options and result values are cast to arrays', function () {
    $comparison = Comparison::factory()->create([
        'comparison_options' => ['normalize' => ['trim' => true]],
    ]);

    expect($comparison->fresh()->comparison_options)->toBe(['normalize' => ['trim' => true]]);

    $result = ComparisonResult::factory()->for($comparison)->create([
        'old_values' => ['name' => 'Old'],
        'new_values' => ['name' => 'New'],
        'changed_fields' => ['name'],
    ])->fresh();

    expect($result->old_values)->toBe(['name' => 'Old'])
        ->and($result->new_values)->toBe(['name' => 'New'])
        ->and($result->changed_fields)->toBe(['name']);
});

test('a record key is unique within a comparison', function () {
    $comparison = Comparison::factory()->create();
    ComparisonResult::factory()->for($comparison)->create(['record_key' => 'a-1']);

    ComparisonResult::factory()->for($comparison)->create(['record_key' => 'a-1']);
})->throws(QueryException::class);

test('the same record key may exist across different comparisons', function () {
    ComparisonResult::factory()->create(['record_key' => 'a-1']);
    ComparisonResult::factory()->create(['record_key' => 'a-1']);

    expect(ComparisonResult::where('record_key', 'a-1')->count())->toBe(2);
});

test('deleting a comparison cascades to its results', function () {
    $comparison = Comparison::factory()->create();
    ComparisonResult::factory()->count(3)->for($comparison)->create();

    $comparison->delete();

    expect(Comparison::count())->toBe(0)
        ->and(ComparisonResult::count())->toBe(0);
});

test('deleting a user cascades to comparisons and their results', function () {
    $user = User::factory()->create();
    $comparison = Comparison::factory()->for($user)->create();
    ComparisonResult::factory()->count(2)->for($comparison)->create();

    $user->delete();

    expect(Comparison::count())->toBe(0)
        ->and(ComparisonResult::count())->toBe(0);
});
