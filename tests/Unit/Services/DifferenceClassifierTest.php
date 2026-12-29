<?php

use App\Enums\ChangeType;
use App\Services\Changelith\DifferenceClassifier;
use App\Services\Changelith\RowDifference;

function classifyRecord(
    ?array $oldValues,
    ?array $newValues,
    array $columns = ['name', 'email'],
): RowDifference {
    return (new DifferenceClassifier)->classify('id-1', $oldValues, $newValues, $columns);
}

test('a record missing from the old file is added', function () {
    $difference = classifyRecord(null, ['name' => 'Alice', 'email' => 'a@example.com']);

    expect($difference->changeType)->toBe(ChangeType::Added)
        ->and($difference->oldValues)->toBe([])
        ->and($difference->newValues)->toBe(['name' => 'Alice', 'email' => 'a@example.com'])
        ->and($difference->changedFields)->toBeNull();
});

test('a record missing from the new file is removed', function () {
    $difference = classifyRecord(['name' => 'Alice', 'email' => 'a@example.com'], null);

    expect($difference->changeType)->toBe(ChangeType::Removed)
        ->and($difference->oldValues)->toBe(['name' => 'Alice', 'email' => 'a@example.com'])
        ->and($difference->newValues)->toBe([])
        ->and($difference->changedFields)->toBeNull();
});

test('matching values are unchanged and report no changed fields', function () {
    $values = ['name' => 'Alice', 'email' => 'a@example.com'];

    $difference = classifyRecord($values, $values);

    expect($difference->changeType)->toBe(ChangeType::Unchanged)
        ->and($difference->changedFields)->toBeNull();
});

test('a differing value is modified and lists only the columns that changed', function () {
    $difference = classifyRecord(
        ['name' => 'Alice', 'email' => 'a@example.com'],
        ['name' => 'Alice', 'email' => 'new@example.com'],
    );

    expect($difference->changeType)->toBe(ChangeType::Modified)
        ->and($difference->changedFields)->toBe(['email']);
});

test('a value present on only one side counts as a change', function () {
    $difference = classifyRecord(['name' => 'Alice'], ['name' => 'Alice', 'email' => 'a@example.com']);

    expect($difference->changeType)->toBe(ChangeType::Modified)
        ->and($difference->changedFields)->toBe(['email']);
});

test('a null value differs from an empty string', function () {
    $difference = classifyRecord(['name' => null], ['name' => '']);

    expect($difference->changeType)->toBe(ChangeType::Modified)
        ->and($difference->changedFields)->toBe(['name']);
});
