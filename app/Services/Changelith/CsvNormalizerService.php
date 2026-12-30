<?php

namespace App\Services\Changelith;

/**
 * Applies {@see NormalizationOptions} to individual cell values.
 *
 * The output is a canonical string (or null) so two cells can be compared with
 * a plain `===`. Normalization is intentionally conservative: a value is only
 * rewritten when a rule clearly recognises it, otherwise it is returned as-is.
 */
final class CsvNormalizerService
{
    /** Currency symbols stripped before a value is read as a number. */
    private const CURRENCY_SYMBOLS = '$€£¥';

    public function normalize(?string $value, NormalizationOptions $options): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($options->trimWhitespace) {
            $value = trim($value);
        }

        if ($options->emptyAsNull && $value === '') {
            return null;
        }

        if ($options->normalizeNumbers) {
            $number = $this->normalizeNumber($value);

            if ($number !== null) {
                return $number;
            }
        }

        if ($options->normalizeDates) {
            $date = $this->normalizeDate($value);

            if ($date !== null) {
                return $date;
            }
        }

        return $value;
    }

    /**
     * @param  list<string|null>  $row
     * @return list<string|null>
     */
    public function normalizeRow(array $row, NormalizationOptions $options): array
    {
        return array_map(
            fn (?string $value): ?string => $this->normalize($value, $options),
            $row,
        );
    }

    /**
     * Returns a canonical numeric string, or null when the value is not a number.
     *
     * Beyond plain decimals it reads the shapes real exports use — a currency
     * symbol, thousands separators, an accounting negative in parentheses — and
     * both the `1,234.50` and `1.234,50` conventions.
     */
    private function normalizeNumber(string $value): ?string
    {
        $candidate = trim($value);
        $negative = false;

        // Accounting negatives, e.g. "(1,234.50)".
        if (str_starts_with($candidate, '(') && str_ends_with($candidate, ')')) {
            $negative = true;
            $candidate = trim(substr($candidate, 1, -1));
        }

        $candidate = $this->unformatNumber($this->stripCurrency($candidate));

        if (! is_numeric($candidate)) {
            return null;
        }

        $float = (float) $candidate;

        if (! is_finite($float)) {
            return null;
        }

        if ($negative) {
            $float = -$float;
        }

        // Whole numbers are rendered without a decimal part ("1.0" -> "1").
        if ($float === (float) (int) $float) {
            return (string) (int) $float;
        }

        $formatted = rtrim(rtrim(number_format($float, 10, '.', ''), '0'), '.');

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    /**
     * Removes a single leading or trailing currency symbol, keeping any sign.
     */
    private function stripCurrency(string $value): string
    {
        $symbols = self::CURRENCY_SYMBOLS;

        if (preg_match("/^\s*([+-]?)\s*[{$symbols}]\s*(.+?)\s*$/u", $value, $matches) === 1) {
            return $matches[1].$matches[2];
        }

        if (preg_match("/^(.+?)\s*[{$symbols}]\s*$/u", $value, $matches) === 1) {
            return $matches[1];
        }

        return $value;
    }

    /**
     * Rewrites a grouped number to a plain `-?\d+(\.\d+)?` string, or returns
     * it unchanged when it uses no separator a rule recognises.
     */
    private function unformatNumber(string $value): string
    {
        // European grouping: dot thousands and a comma decimal, e.g. "1.234,50".
        if (preg_match('/^-?\d{1,3}(?:\.\d{3})+,\d+$/', $value) === 1) {
            return str_replace(['.', ','], ['', '.'], $value);
        }

        // US grouping: comma thousands, e.g. "1,234.50".
        if (preg_match('/^-?\d{1,3}(?:,\d{3})+(?:\.\d+)?$/', $value) === 1) {
            return str_replace(',', '', $value);
        }

        // A bare decimal comma, e.g. "1234,50".
        if (preg_match('/^-?\d+,\d+$/', $value) === 1) {
            return str_replace(',', '.', $value);
        }

        return $value;
    }

    /**
     * Returns an ISO `Y-m-d` string, or null when the value is not a date.
     *
     * `Y-m-d`, `d/m/Y`, `m/d/Y` and their `.`- and `-`-separated cousins are
     * understood, a two-digit year is read as 20xx, and a timestamp is reduced
     * to the day it falls on so `2024-01-02 13:45` equals `2024-01-02`.
     */
    private function normalizeDate(string $value): ?string
    {
        $datePart = $value;

        // A timestamp compares by the day it falls on, so the time is dropped.
        if (preg_match('/^(\d{1,4}[-\/.]\d{1,2}[-\/.]\d{1,4})[ T]\d{1,2}:\d{2}(?::\d{2})?(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?$/', $value, $matches) === 1) {
            $datePart = $matches[1];
        }

        if (preg_match('/^(\d{1,4})([-\/.])(\d{1,2})\2(\d{1,4})$/', $datePart, $parts) !== 1) {
            return null;
        }

        [, $first, , $second, $third] = $parts;

        foreach ($this->dateCandidates($first, $second, $third) as [$year, $month, $day]) {
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return null;
    }

    /**
     * The plausible (year, month, day) readings of a date, most likely first.
     *
     * A day-before-month order means an ambiguous value such as `01/02/2024` is
     * read day-first, as documented on {@see NormalizationOptions}.
     *
     * @return list<array{int, int, int}>
     */
    private function dateCandidates(string $first, string $second, string $third): array
    {
        // Year first, e.g. "2024-01-02" or "2024.01.02".
        if (strlen($first) === 4) {
            return [[(int) $first, (int) $second, (int) $third]];
        }

        // Two-digit year last, e.g. "02/01/24" -> 2024.
        if (strlen($third) === 2) {
            $year = 2000 + (int) $third;

            return [[$year, (int) $second, (int) $first], [$year, (int) $first, (int) $second]];
        }

        // Four-digit year last: day-first before month-first.
        if (strlen($third) === 4) {
            return [[(int) $third, (int) $second, (int) $first], [(int) $third, (int) $first, (int) $second]];
        }

        return [];
    }
}
