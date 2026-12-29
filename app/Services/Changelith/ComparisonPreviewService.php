<?php

namespace App\Services\Changelith;

/**
 * Describes the two staged files for the configure step (B3) and the structure
 * warnings that belong with them (B4).
 *
 * It reads both files with the same parser the comparison uses, so what the
 * user previews is exactly what will be compared. Nothing here mutates the
 * files or touches the database.
 */
final class ComparisonPreviewService
{
    /** How many data rows of each file are shown as a sample. */
    private const SAMPLE_ROWS = 5;

    public function __construct(private readonly CsvParserService $parser) {}

    /**
     * @param  string  $oldPath  Absolute path to the staged old file.
     * @param  string  $newPath  Absolute path to the staged new file.
     * @return array{
     *   old: array{name: string, size: int, headers: list<string>, sample_rows: list<list<string|null>>, row_count: int, column_count: int, malformed_count: int, encoding: string},
     *   new: array{name: string, size: int, headers: list<string>, sample_rows: list<list<string|null>>, row_count: int, column_count: int, malformed_count: int, encoding: string},
     *   common_columns: list<string>,
     *   columns_only_in_old: list<string>,
     *   columns_only_in_new: list<string>,
     * }
     */
    public function build(DraftFile $old, string $oldPath, DraftFile $new, string $newPath): array
    {
        $oldCsv = $this->parser->parse($oldPath);
        $newCsv = $this->parser->parse($newPath);

        return [
            'old' => $this->describe($old, $oldCsv),
            'new' => $this->describe($new, $newCsv),
            'common_columns' => array_values(array_intersect($oldCsv->headers, $newCsv->headers)),
            'columns_only_in_old' => array_values(array_diff($oldCsv->headers, $newCsv->headers)),
            'columns_only_in_new' => array_values(array_diff($newCsv->headers, $oldCsv->headers)),
        ];
    }

    /**
     * @return array{name: string, size: int, headers: list<string>, sample_rows: list<list<string|null>>, row_count: int, column_count: int, malformed_count: int, encoding: string}
     */
    private function describe(DraftFile $file, ParsedCsv $csv): array
    {
        return [
            'name' => $file->name,
            'size' => $file->size,
            'headers' => $csv->headers,
            'sample_rows' => array_slice($csv->rows, 0, self::SAMPLE_ROWS),
            'row_count' => $csv->rowCount(),
            'column_count' => $csv->columnCount(),
            'malformed_count' => count($csv->malformedRows),
            'encoding' => $csv->encoding,
        ];
    }
}
