<?php

namespace App\Services\Changelith;

/**
 * Renders comparison results as a downloadable CSV report (C5).
 *
 * The output follows RFC 4180: comma-separated fields, double-quote quoting
 * with embedded quotes doubled, CRLF record separators, and no proprietary
 * backslash escaping — so the file opens correctly in spreadsheets and reads
 * back identically through any conforming CSV reader.
 */
final class ComparisonExportService
{
    /** RFC 4180 mandates a carriage-return + line-feed between records. */
    private const EOL = "\r\n";

    /**
     * One row per record: the identifier, what happened to it, which columns
     * changed, then the old and new value of every compared column.
     *
     * @param  string  $identifierColumn  Name of the matched column, used as the first header.
     */
    public function export(ComparisonOutcome $outcome, string $identifierColumn): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new ComparisonException('The export buffer could not be opened.');
        }

        $this->write($handle, $this->headerRow($outcome->columns, $identifierColumn));

        foreach ($outcome->differences as $difference) {
            $this->write($handle, $this->dataRow($difference, $outcome->columns));
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private function headerRow(array $columns, string $identifierColumn): array
    {
        $header = [$identifierColumn, 'change_type', 'changed_fields'];

        foreach ($columns as $column) {
            $header[] = "{$column} (old)";
            $header[] = "{$column} (new)";
        }

        return $header;
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private function dataRow(RowDifference $difference, array $columns): array
    {
        $row = [
            $difference->recordKey,
            $difference->changeType->label(),
            implode(', ', $difference->changedFields ?? []),
        ];

        foreach ($columns as $column) {
            // A value missing on one side exports as an empty cell, so added and
            // removed records stay readable rather than showing "null".
            $row[] = $difference->oldValues[$column] ?? '';
            $row[] = $difference->newValues[$column] ?? '';
        }

        return $row;
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $fields
     */
    private function write($handle, array $fields): void
    {
        fputcsv($handle, $fields, ',', '"', '', self::EOL);
    }
}
