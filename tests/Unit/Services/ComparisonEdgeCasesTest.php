<?php

use App\Services\Changelith\ComparisonException;
use App\Services\Changelith\ComparisonOutcome;
use App\Services\Changelith\ComparisonService;
use App\Services\Changelith\CsvNormalizerService;
use App\Services\Changelith\CsvParserService;
use App\Services\Changelith\DifferenceClassifier;
use App\Services\Changelith\NormalizationOptions;

/**
 * Pin down the edge cases from the brief (C6) by running whole files through
 * the engine: parse, compare, classify.
 *
 * @param  list<string>|null  $columns
 */
function edgeOutcome(
    string $oldCsv,
    string $newCsv,
    string $identifier = 'id',
    ?array $columns = null,
    ?NormalizationOptions $options = null,
): ComparisonOutcome {
    $parser = new CsvParserService;

    return (new ComparisonService(new CsvNormalizerService, new DifferenceClassifier))
        ->compare(
            $parser->parse(tempCsvFile($oldCsv)),
            $parser->parse(tempCsvFile($newCsv)),
            $identifier,
            $options ?? new NormalizationOptions,
            $columns,
        );
}

test('it matches records when the columns are in a different order', function () {
    $outcome = edgeOutcome(
        "id,name,email\n1,Alice,a@example.com\n",
        "email,id,name\na@example.com,1,Alice\n",
    );

    expect($outcome->summary->unchanged)->toBe(1)
        ->and($outcome->summary->total())->toBe(1);
});

test('it ignores columns left out of the comparison', function () {
    $outcome = edgeOutcome(
        "id,name,email\n1,Alice,a@example.com\n",
        "id,name,email\n1,Alice,moved@example.com\n",
        columns: ['name'],
    );

    expect($outcome->summary->unchanged)->toBe(1)
        ->and($outcome->summary->modified)->toBe(0);
});

test('it treats whitespace-only differences as unchanged', function () {
    $outcome = edgeOutcome("id,name\n1,  Alice  \n", "id,name\n1,Alice\n");

    expect($outcome->summary->unchanged)->toBe(1);
});

test('it treats an empty value and a whitespace-only value as the same by default', function () {
    $outcome = edgeOutcome("id,name,email\n1,Alice,\n", "id,name,email\n1,Alice,   \n");

    expect($outcome->summary->unchanged)->toBe(1);
});

test('it treats differently formatted numbers as unchanged when number normalization is on', function () {
    $outcome = edgeOutcome(
        "id,amount\n1,\"1,000\"\n",
        "id,amount\n1,1000\n",
        options: new NormalizationOptions(normalizeNumbers: true),
    );

    expect($outcome->summary->unchanged)->toBe(1);
});

test('it treats differently formatted dates as unchanged when date normalization is on', function () {
    $outcome = edgeOutcome(
        "id,joined\n1,02/01/2024\n",
        "id,joined\n1,2024-01-02\n",
        options: new NormalizationOptions(normalizeDates: true),
    );

    expect($outcome->summary->unchanged)->toBe(1);
});

test('it compares a Windows-1252 file against a UTF-8 file', function () {
    // 0xE9 is "é" in Windows-1252 and is not valid UTF-8.
    $outcome = edgeOutcome("id,name\n1,Andr\xE9\n", "id,name\n1,André\n");

    expect($outcome->summary->unchanged)->toBe(1);
});

test('it excludes malformed rows from the comparison but reports them on the parsed file', function () {
    $parser = new CsvParserService;
    $old = $parser->parse(tempCsvFile("id,name\n1,Alice\n2,Bob,extra\n3,Cara\n"));

    $outcome = (new ComparisonService(new CsvNormalizerService, new DifferenceClassifier))
        ->compare($old, $parser->parse(tempCsvFile("id,name\n1,Alice\n3,Cara\n")), 'id', new NormalizationOptions);

    expect($old->malformedRows)->toBe([3])
        ->and($outcome->summary->unchanged)->toBe(2)
        ->and($outcome->summary->total())->toBe(2);
});

test('it treats a column that exists in only one file as a change', function () {
    $outcome = edgeOutcome("id,name\n1,Alice\n", "id,name,email\n1,Alice,a@example.com\n");

    expect($outcome->summary->modified)->toBe(1)
        ->and($outcome->summary->added)->toBe(0)
        ->and($outcome->summary->removed)->toBe(0);
});

test('it treats header names as case-sensitive', function () {
    expect(fn () => edgeOutcome("id,name\n1,Alice\n", "ID,name\n1,Alice\n"))
        ->toThrow(ComparisonException::class);
});
