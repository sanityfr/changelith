<?php

namespace App\Services\Changelith;

/**
 * The raw result of reading a CSV file, before any normalization is applied.
 *
 * Rows are positional (indexed to match the header) so that duplicate or
 * reordered columns never confuse the comparison. Only the header row is
 * trimmed; cell values are kept exactly as they appear in the file.
 */
final readonly class ParsedCsv
{
    /**
     * @param  list<string>  $headers  Column names, in file order.
     * @param  list<list<string|null>>  $rows  Data rows, each matching the header order.
     * @param  list<int>  $malformedRows  1-based line numbers of rows whose column count did not match the header.
     */
    public function __construct(
        public array $headers,
        public array $rows,
        public array $malformedRows = [],
        public string $encoding = 'UTF-8',
    ) {}

    public function rowCount(): int
    {
        return count($this->rows);
    }

    public function columnCount(): int
    {
        return count($this->headers);
    }

    public function hasHeader(string $column): bool
    {
        return in_array($column, $this->headers, true);
    }

    /**
     * The position (0-based) of a column, or null when it is absent.
     */
    public function indexOf(string $column): ?int
    {
        $index = array_search($column, $this->headers, true);

        return $index === false ? null : $index;
    }
}
