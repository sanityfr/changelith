<?php

use App\Enums\ChangeType;
use App\Services\Changelith\ComparisonException;
use App\Services\Changelith\ComparisonOutcome;
use App\Services\Changelith\ComparisonService;
use App\Services\Changelith\CsvNormalizerService;
use App\Services\Changelith\CsvParserService;
use App\Services\Changelith\DifferenceClassifier;
use App\Services\Changelith\NormalizationOptions;
use App\Services\Changelith\ParsedCsv;
use App\Services\Changelith\RowDifference;

function runComparison(
    ParsedCsv $old,
    ParsedCsv $new,
    string $identifier = 'id',
    ?array $columns = null,
    ?NormalizationOptions $options = null,
): ComparisonOutcome {
    return (new ComparisonService(new CsvNormalizerService, new DifferenceClassifier))
        ->compare($old, $new, $identifier, $options ?? new NormalizationOptions, $columns);
}

/**
 * @param  list<RowDifference>  $differences
 */
function differenceFor(array $differences, string $key): RowDifference
{
    foreach ($differences as $difference) {
        if ($difference->recordKey === $key) {
            return $difference;
        }
    }

    throw new RuntimeException("No difference was produced for record '{$key}'.");
}

test('it classifies unchanged, modified, removed and added records', function () {
    $old = new ParsedCsv(['id', 'name'], [
        ['1', 'Alice'],
        ['2', 'Bob'],
        ['3', 'Cara'],
    ]);
    $new = new ParsedCsv(['id', 'name'], [
        ['1', 'Alice'],
        ['2', 'Bobby'],
        ['4', 'Dan'],
    ]);

    $outcome = runComparison($old, $new);

    expect($outcome->summary->unchanged)->toBe(1)
        ->and($outcome->summary->modified)->toBe(1)
        ->and($outcome->summary->added)->toBe(1)
        ->and($outcome->summary->removed)->toBe(1)
        ->and($outcome->summary->total())->toBe(4);

    expect(differenceFor($outcome->differences, '1')->changeType)->toBe(ChangeType::Unchanged)
        ->and(differenceFor($outcome->differences, '2')->changeType)->toBe(ChangeType::Modified)
        ->and(differenceFor($outcome->differences, '2')->changedFields)->toBe(['name'])
        ->and(differenceFor($outcome->differences, '3')->changeType)->toBe(ChangeType::Removed)
        ->and(differenceFor($outcome->differences, '4')->changeType)->toBe(ChangeType::Added);
});

test('it normalizes values before comparing them', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', '  Alice  ']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);

    expect(runComparison($old, $new)->summary->unchanged)->toBe(1);
});

test('it matches identifiers through normalization', function () {
    $old = new ParsedCsv(['id', 'name'], [[' 1 ', 'Alice']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);

    expect(runComparison($old, $new)->summary->unchanged)->toBe(1);
});

test('it compares every column except the identifier by default', function () {
    $old = new ParsedCsv(['id', 'name', 'email'], [['1', 'Alice', 'a@example.com']]);
    $new = new ParsedCsv(['id', 'name', 'email'], [['1', 'Alice', 'b@example.com']]);

    $outcome = runComparison($old, $new);

    expect($outcome->columns)->toBe(['name', 'email'])
        ->and($outcome->summary->modified)->toBe(1)
        ->and(differenceFor($outcome->differences, '1')->changedFields)->toBe(['email']);
});

test('it compares columns that exist in only one file', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);
    $new = new ParsedCsv(['id', 'name', 'email'], [['1', 'Alice', 'a@example.com']]);

    $outcome = runComparison($old, $new);

    expect($outcome->columns)->toBe(['name', 'email'])
        ->and($outcome->summary->modified)->toBe(1)
        ->and(differenceFor($outcome->differences, '1')->changedFields)->toBe(['email']);
});

test('it honours an explicit list of columns to compare', function () {
    $old = new ParsedCsv(['id', 'name', 'email'], [['1', 'Alice', 'a@example.com']]);
    $new = new ParsedCsv(['id', 'name', 'email'], [['1', 'Alice', 'b@example.com']]);

    $outcome = runComparison($old, $new, columns: ['name']);

    expect($outcome->columns)->toBe(['name'])
        ->and($outcome->summary->unchanged)->toBe(1);
});

test('it keeps old-file order and appends records that only exist in the new file', function () {
    $old = new ParsedCsv(['id', 'name'], [['2', 'Bob'], ['1', 'Alice']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['9', 'Zoe']]);

    $outcome = runComparison($old, $new);

    expect(array_map(fn (RowDifference $row): string => $row->recordKey, $outcome->differences))
        ->toBe(['2', '1', '9']);
});

test('it throws when the identifier column is missing from a file', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);
    $new = new ParsedCsv(['ref', 'name'], [['1', 'Alice']]);

    expect(fn () => runComparison($old, $new))->toThrow(ComparisonException::class);
});

test('it refuses a file with an empty identifier', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['', 'Bob']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);

    expect(fn () => runComparison($old, $new))->toThrow(ComparisonException::class);
});

test('it refuses a file with duplicate identifiers', function () {
    $old = new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['1', 'Bob']]);
    $new = new ParsedCsv(['id', 'name'], [['1', 'Alice']]);

    expect(fn () => runComparison($old, $new))->toThrow(ComparisonException::class);
});

test('it compares two CSV files end to end', function () {
    $parser = new CsvParserService;

    $old = $parser->parse(tempCsvFile("id,name\n1,Alice\n2,Bob\n"));
    $new = $parser->parse(tempCsvFile("id,name\n1,Alice\n2,Robert\n3,Cara\n"));

    $outcome = runComparison($old, $new);

    expect($outcome->summary->unchanged)->toBe(1)
        ->and($outcome->summary->modified)->toBe(1)
        ->and($outcome->summary->added)->toBe(1)
        ->and($outcome->summary->removed)->toBe(0)
        ->and(differenceFor($outcome->differences, '2')->changedFields)->toBe(['name']);
});
