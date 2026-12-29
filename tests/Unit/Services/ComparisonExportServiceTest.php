<?php

use App\Enums\ChangeType;
use App\Services\Changelith\ComparisonExportService;
use App\Services\Changelith\ComparisonOutcome;
use App\Services\Changelith\ComparisonService;
use App\Services\Changelith\ComparisonSummary;
use App\Services\Changelith\CsvNormalizerService;
use App\Services\Changelith\DifferenceClassifier;
use App\Services\Changelith\NormalizationOptions;
use App\Services\Changelith\ParsedCsv;
use App\Services\Changelith\RowDifference;

/**
 * @param  list<RowDifference>  $differences
 * @param  list<string>  $columns
 */
function exportOutcome(array $differences, array $columns = ['name', 'email']): ComparisonOutcome
{
    return new ComparisonOutcome($differences, ComparisonSummary::fromDifferences($differences), $columns);
}

/**
 * Read an exported CSV back into rows, using the same RFC 4180 settings the
 * export writes with.
 *
 * @return list<list<string|null>>
 */
function exportRows(string $csv): array
{
    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $csv);
    rewind($handle);

    $rows = [];

    while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
        if ($row === [null]) {
            continue;
        }

        $rows[] = $row;
    }

    fclose($handle);

    return $rows;
}

test('the header names the identifier and an old/new pair per column', function () {
    $csv = (new ComparisonExportService)->export(exportOutcome([]), 'id');

    expect(exportRows($csv)[0])->toBe([
        'id', 'change_type', 'changed_fields', 'name (old)', 'name (new)', 'email (old)', 'email (new)',
    ]);
});

test('each record becomes one row with its key, label and changed fields', function () {
    $difference = new RowDifference(
        '1',
        ChangeType::Modified,
        ['name' => 'Alice', 'email' => 'a@example.com'],
        ['name' => 'Alice', 'email' => 'b@example.com'],
        ['email'],
    );

    $rows = exportRows((new ComparisonExportService)->export(exportOutcome([$difference]), 'id'));

    expect($rows)->toHaveCount(2)
        ->and($rows[1])->toBe(['1', 'Modified', 'email', 'Alice', 'Alice', 'a@example.com', 'b@example.com']);
});

test('the missing side is left empty for added and removed records', function () {
    $added = new RowDifference('1', ChangeType::Added, [], ['name' => 'Alice', 'email' => 'a@example.com']);
    $removed = new RowDifference('2', ChangeType::Removed, ['name' => 'Bob', 'email' => 'b@example.com'], []);

    $rows = exportRows((new ComparisonExportService)->export(exportOutcome([$added, $removed]), 'id'));

    expect($rows[1])->toBe(['1', 'Added', '', '', 'Alice', '', 'a@example.com'])
        ->and($rows[2])->toBe(['2', 'Removed', '', 'Bob', '', 'b@example.com', '']);
});

test('it escapes commas, quotes and newlines per RFC 4180', function () {
    $difference = new RowDifference(
        '1',
        ChangeType::Modified,
        ['name' => 'He said "hi", ok', 'email' => 'x'],
        ['name' => "line1\nline2", 'email' => 'x'],
        ['name'],
    );

    $csv = (new ComparisonExportService)->export(exportOutcome([$difference]), 'id');

    expect($csv)->toContain('"He said ""hi"", ok"')
        ->and($csv)->toContain("\"line1\nline2\"")
        ->and(exportRows($csv)[1])->toBe(['1', 'Modified', 'name', 'He said "hi", ok', "line1\nline2", 'x', 'x']);
});

test('records are separated by CRLF', function () {
    $difference = new RowDifference('1', ChangeType::Added, [], ['name' => 'Alice', 'email' => 'a@example.com']);

    $csv = (new ComparisonExportService)->export(exportOutcome([$difference]), 'id');

    expect(substr_count($csv, "\r\n"))->toBe(2)
        ->and($csv)->toEndWith("\r\n");
});

test('a comparison with no differences still exports its header', function () {
    $csv = (new ComparisonExportService)->export(exportOutcome([]), 'id');

    expect(exportRows($csv))->toHaveCount(1)
        ->and($csv)->toEndWith("\r\n");
});

test('it exports the result of a real comparison', function () {
    $comparison = new ComparisonService(new CsvNormalizerService, new DifferenceClassifier);

    $outcome = $comparison->compare(
        new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['2', 'Bob']]),
        new ParsedCsv(['id', 'name'], [['1', 'Alice'], ['2', 'Robert'], ['3', 'Cara']]),
        'id',
        new NormalizationOptions,
    );

    $rows = exportRows((new ComparisonExportService)->export($outcome, 'id'));

    expect($rows)->toHaveCount(4)
        ->and($rows[1])->toBe(['1', 'Unchanged', '', 'Alice', 'Alice'])
        ->and($rows[2])->toBe(['2', 'Modified', 'name', 'Bob', 'Robert'])
        ->and($rows[3])->toBe(['3', 'Added', '', '', 'Cara']);
});
