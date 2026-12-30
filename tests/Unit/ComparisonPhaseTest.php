<?php

use App\Enums\ComparisonPhase;

test('the phases name the steps of a queued run', function () {
    expect(array_column(ComparisonPhase::cases(), 'value'))->toBe(['comparing', 'storing']);
});

test('phases round-trip through their string value', function () {
    foreach (ComparisonPhase::cases() as $case) {
        expect(ComparisonPhase::from($case->value))->toBe($case);
    }
});
