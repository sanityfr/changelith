<?php

use App\Enums\ChangeType;

test('every change type exposes a human readable label', function () {
    expect(ChangeType::Added->label())->toBe('Added')
        ->and(ChangeType::Removed->label())->toBe('Removed')
        ->and(ChangeType::Modified->label())->toBe('Modified')
        ->and(ChangeType::Unchanged->label())->toBe('Unchanged');
});

test('change types round-trip through their string value', function () {
    foreach (ChangeType::cases() as $case) {
        expect(ChangeType::from($case->value))->toBe($case);
    }
});
