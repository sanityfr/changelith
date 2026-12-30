<?php

use App\Services\Changelith\ComparisonException;
use App\Services\Changelith\ComparisonService;
use App\Services\Changelith\CsvNormalizerService;
use App\Services\Changelith\DifferenceClassifier;
use App\Services\Changelith\NormalizationOptions;
use App\Services\Changelith\ParsedCsv;

/**
 * Run a comparison while collecting every (current, total) progress report.
 *
 * @param  list<array{int, int}>  $reports  Collected by reference.
 */
function compareWithProgress(ParsedCsv $old, ParsedCsv $new, array &$reports): void
{
    (new ComparisonService(new CsvNormalizerService, new DifferenceClassifier))
        ->compare(
            $old,
            $new,
            'id',
            new NormalizationOptions,
            null,
            function (int $current, int $total) use (&$reports): void {
                $reports[] = [$current, $total];
            },
        );
}

test('it reports progress for every row across both files', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['2', 'Bob'], ['3', 'Cara']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['2', 'Bobby'], ['4', 'Dan']]);

    $reports = [];
    compareWithProgress($old, $new, $reports);

    // Three old rows plus three new rows are each read once, so the total is
    // real from the first report rather than growing as rows are found.
    expect($reports)->not->toBeEmpty()
        ->and($reports[0])->toBe([1, 6])
        ->and($reports[array_key_last($reports)])->toBe([6, 6])
        ->and(array_column($reports, 0))->toBe([1, 2, 3, 4, 5, 6]);
});

test('progress counts a row before its identifier can be rejected', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['', 'Ghost']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);

    $reports = [];

    // The empty identifier throws, but both rows were still counted as read.
    // The reports are captured by reference, so the closure must close over
    // them explicitly (an arrow function would only capture a copy).
    expect(function () use ($old, $new, &$reports): void {
        compareWithProgress($old, $new, $reports);
    })->toThrow(ComparisonException::class);

    expect($reports)->toBe([[1, 3], [2, 3]]);
});
