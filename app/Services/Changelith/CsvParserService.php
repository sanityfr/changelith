<?php

namespace App\Services\Changelith;

use SplFileObject;

/**
 * Reads a CSV file into headers and rows (ADR-02: native fgetcsv / SplFileObject).
 *
 * The parser is deliberately forgiving about formatting and strict about
 * structure: it strips a UTF-8 byte-order mark, converts common single-byte
 * encodings to UTF-8, skips blank lines, and reports (without failing on) rows
 * whose column count does not match the header.
 */
final class CsvParserService
{
    /**
     * Encodings tried when the file is not valid UTF-8. Windows-1252 is the
     * common default for spreadsheet exports.
     *
     * @var list<string>
     */
    private const DETECT_ORDER = ['UTF-8', 'Windows-1252', 'ISO-8859-1'];

    public function __construct(
        private readonly string $delimiter = ',',
        private readonly string $enclosure = '"',
        private readonly string $escape = '\\',
    ) {}

    /**
     * @throws CsvParseException when the file is missing/unreadable or has no header row.
     */
    public function parse(string $path): ParsedCsv
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new CsvParseException("The CSV file is not readable: {$path}");
        }

        $encoding = $this->detectEncoding($path);

        $file = new SplFileObject($path, 'r');
        $file->setFlags(
            SplFileObject::READ_CSV
            | SplFileObject::READ_AHEAD
            | SplFileObject::SKIP_EMPTY
            | SplFileObject::DROP_NEW_LINE
        );
        $file->setCsvControl($this->delimiter, $this->enclosure, $this->escape);

        /** @var list<string>|null $headers */
        $headers = null;
        /** @var list<list<string|null>> $rows */
        $rows = [];
        /** @var list<int> $malformedRows */
        $malformedRows = [];

        foreach ($file as $line => $row) {
            // A blank line is read as [null]; skip it rather than treat it as data.
            if (! is_array($row) || $row === [null]) {
                continue;
            }

            /** @var list<string|null> $cells */
            $cells = array_values($row);
            $cells = $this->convertRow($cells, $encoding);

            if ($headers === null) {
                $headers = $this->normalizeHeaders($cells);

                continue;
            }

            if (count($cells) !== count($headers)) {
                // SplFileObject line keys are 0-based; report the physical line.
                $malformedRows[] = $line + 1;

                continue;
            }

            $rows[] = $cells;
        }

        if ($headers === null) {
            throw new CsvParseException('The CSV file is empty and has no header row.');
        }

        return new ParsedCsv($headers, $rows, $malformedRows, $encoding);
    }

    /**
     * Best-effort detection from the first few kilobytes, falling back to UTF-8.
     */
    private function detectEncoding(string $path): string
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return 'UTF-8';
        }

        $sample = (string) fread($handle, 4096);
        fclose($handle);

        return mb_detect_encoding($sample, self::DETECT_ORDER, true) ?: 'UTF-8';
    }

    /**
     * @param  list<string|null>  $row
     * @return list<string|null>
     */
    private function convertRow(array $row, string $encoding): array
    {
        return array_map(
            fn (?string $value): ?string => is_string($value) ? $this->toUtf8($value, $encoding) : null,
            $row,
        );
    }

    /**
     * @param  list<string|null>  $row
     * @return list<string>
     */
    private function normalizeHeaders(array $row): array
    {
        $headers = array_map(
            fn (?string $value): string => trim((string) $value),
            $row,
        );

        if ($headers !== []) {
            $headers[0] = $this->stripBom($headers[0]);
        }

        return $headers;
    }

    private function toUtf8(string $value, string $encoding): string
    {
        if ($value === '' || $encoding === 'UTF-8') {
            return $value;
        }

        $converted = mb_convert_encoding($value, 'UTF-8', $encoding);

        // Fall back to the original bytes if the conversion could not be done.
        return $converted === false ? $value : $converted;
    }

    private function stripBom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }
}
