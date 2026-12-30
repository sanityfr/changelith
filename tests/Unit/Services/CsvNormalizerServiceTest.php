<?php

use App\Services\Changelith\CsvNormalizerService;
use App\Services\Changelith\NormalizationOptions;

function normalizeCell(?string $value, ?NormalizationOptions $options = null): ?string
{
    return (new CsvNormalizerService)->normalize($value, $options ?? new NormalizationOptions);
}

test('it trims surrounding whitespace by default', function () {
    expect(normalizeCell('  Alice  '))->toBe('Alice');
});

test('it treats empty values as null by default', function () {
    expect(normalizeCell(''))->toBeNull()
        ->and(normalizeCell('   '))->toBeNull()
        ->and(normalizeCell(null))->toBeNull();
});

test('it keeps empty strings when empty-as-null is disabled', function () {
    $options = new NormalizationOptions(trimWhitespace: false, emptyAsNull: false);

    expect(normalizeCell('', $options))->toBe('');
});

test('it leaves numbers untouched unless number normalization is enabled', function () {
    expect(normalizeCell('1,000'))->toBe('1,000');
});

test('it normalizes numbers when enabled', function () {
    $options = new NormalizationOptions(normalizeNumbers: true);

    expect(normalizeCell('1,000', $options))->toBe('1000')
        ->and(normalizeCell('1000', $options))->toBe('1000')
        ->and(normalizeCell('1,000.0', $options))->toBe('1000')
        ->and(normalizeCell('1.50', $options))->toBe('1.5')
        ->and(normalizeCell(' 42 ', $options))->toBe('42')
        ->and(normalizeCell('-0.0', $options))->toBe('0');
});

test('it reads currencies, grouping and accounting negatives when normalizing numbers', function () {
    $options = new NormalizationOptions(normalizeNumbers: true);

    expect(normalizeCell('$1,000', $options))->toBe('1000')
        ->and(normalizeCell('€1.234,50', $options))->toBe('1234.5')
        ->and(normalizeCell('1.234,50', $options))->toBe('1234.5')
        ->and(normalizeCell('1234,50', $options))->toBe('1234.5')
        ->and(normalizeCell('(500)', $options))->toBe('-500')
        ->and(normalizeCell('(1,234.50)', $options))->toBe('-1234.5')
        ->and(normalizeCell('£12', $options))->toBe('12');
});

test('it leaves non-numeric values alone when number normalization is enabled', function () {
    $options = new NormalizationOptions(normalizeNumbers: true);

    expect(normalizeCell('Alice', $options))->toBe('Alice');
});

test('it normalizes dates when enabled', function () {
    $options = new NormalizationOptions(normalizeDates: true);

    expect(normalizeCell('2024-01-02', $options))->toBe('2024-01-02')
        ->and(normalizeCell('2024/1/2', $options))->toBe('2024-01-02')
        ->and(normalizeCell('01/02/2024', $options))->toBe('2024-02-01')
        ->and(normalizeCell('02/01/2024', $options))->toBe('2024-01-02')
        ->and(normalizeCell('02-01-2024', $options))->toBe('2024-01-02');
});

test('it reads dotted dates, two-digit years and timestamps when normalizing dates', function () {
    $options = new NormalizationOptions(normalizeDates: true);

    expect(normalizeCell('2024.01.02', $options))->toBe('2024-01-02')
        ->and(normalizeCell('02.01.2024', $options))->toBe('2024-01-02')
        ->and(normalizeCell('02/01/24', $options))->toBe('2024-01-02')
        ->and(normalizeCell('2024-01-02 13:45:00', $options))->toBe('2024-01-02')
        ->and(normalizeCell('2024-01-02T13:45:00Z', $options))->toBe('2024-01-02');
});

test('it leaves non-date values alone when date normalization is enabled', function () {
    $options = new NormalizationOptions(normalizeDates: true);

    expect(normalizeCell('not a date', $options))->toBe('not a date')
        ->and(normalizeCell('2024-13-40', $options))->toBe('2024-13-40');
});

test('normalization options round-trip through an array', function () {
    $options = new NormalizationOptions(
        trimWhitespace: false,
        emptyAsNull: false,
        normalizeNumbers: true,
        normalizeDates: true,
    );

    expect(NormalizationOptions::fromArray($options->toArray())->toArray())->toBe($options->toArray());
});
