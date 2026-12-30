<?php

use App\Enums\ComparisonStatus;

test('every status exposes a human readable label', function () {
    expect(ComparisonStatus::Pending->label())->toBe('Pending')
        ->and(ComparisonStatus::Processing->label())->toBe('Processing')
        ->and(ComparisonStatus::Completed->label())->toBe('Completed')
        ->and(ComparisonStatus::Failed->label())->toBe('Failed');
});

test('only pending and processing count as in progress', function () {
    expect(ComparisonStatus::Pending->isInProgress())->toBeTrue()
        ->and(ComparisonStatus::Processing->isInProgress())->toBeTrue()
        ->and(ComparisonStatus::Completed->isInProgress())->toBeFalse()
        ->and(ComparisonStatus::Failed->isInProgress())->toBeFalse();
});

test('statuses round-trip through their string value', function () {
    foreach (ComparisonStatus::cases() as $case) {
        expect(ComparisonStatus::from($case->value))->toBe($case);
    }
});
