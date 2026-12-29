<?php

use App\Services\Changelith\CsvParseException;
use App\Services\Changelith\CsvParserService;

test('it reads the header row and data rows', function () {
    $parsed = (new CsvParserService)->parse(tempCsvFile("id,name\n1,Alice\n2,Bob\n"));

    expect($parsed->headers)->toBe(['id', 'name'])
        ->and($parsed->rows)->toBe([
            ['1', 'Alice'],
            ['2', 'Bob'],
        ])
        ->and($parsed->rowCount())->toBe(2)
        ->and($parsed->columnCount())->toBe(2);
});

test('it strips a UTF-8 byte order mark from the first header', function () {
    $parsed = (new CsvParserService)->parse(tempCsvFile("\xEF\xBB\xBFid,name\n1,Alice\n"));

    expect($parsed->headers)->toBe(['id', 'name']);
});

test('it skips blank lines', function () {
    $parsed = (new CsvParserService)->parse(tempCsvFile("id,name\n\n1,Alice\n\n"));

    expect($parsed->rowCount())->toBe(1);
});

test('it reports rows whose column count does not match the header', function () {
    $parsed = (new CsvParserService)->parse(tempCsvFile("id,name\n1,Alice\n2\n3,Carol,extra\n"));

    expect($parsed->rows)->toBe([['1', 'Alice']])
        ->and($parsed->malformedRows)->toBe([3, 4]);
});

test('it keeps quoted fields containing commas and newlines intact', function () {
    $parsed = (new CsvParserService)->parse(tempCsvFile("id,note\n1,\"a, b\"\n2,\"line1\nline2\"\n"));

    expect($parsed->rows)->toBe([
        ['1', 'a, b'],
        ['2', "line1\nline2"],
    ]);
});

test('it converts Windows-1252 content to UTF-8', function () {
    // 0xE9 is "é" in Windows-1252 and is not valid UTF-8.
    $parsed = (new CsvParserService)->parse(tempCsvFile("id,name\n1,Andr\xE9\n"));

    expect($parsed->encoding)->toBe('Windows-1252')
        ->and($parsed->rows[0][1])->toBe('André');
});

test('it throws when the file does not exist', function () {
    (new CsvParserService)->parse(sys_get_temp_dir().'/changelith_missing_'.uniqid().'.csv');
})->throws(CsvParseException::class);

test('it throws when the file has no header row', function () {
    (new CsvParserService)->parse(tempCsvFile(''));
})->throws(CsvParseException::class);
