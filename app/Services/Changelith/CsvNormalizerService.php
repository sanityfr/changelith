<?php

namespace App\Services\Changelith;

use DateTimeImmutable;

/**
 * Applies {@see NormalizationOptions} to individual cell values.
 *
 * The output is a canonical string (or null) so two cells can be compared with
 * a plain `===`. Normalization is intentionally conservative: a value is only
 * rewritten when a rule clearly recognises it, otherwise it is returned as-is.
 */
final class CsvNormalizerService
{
    /**
     * Date formats tried in order; the first that parses cleanly wins, so an
     * ISO value is never misinterpreted. Day-first is tried before month-first,
     * which means an ambiguous value such as `01/02/2024` is read as
     * 1 February 2024.
     *
     * @var list<string>
     */
    private const DATE_FORMATS = ['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'm/d/Y', 'd.m.Y'];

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
     */
    private function normalizeNumber(string $value): ?string
    {
        $candidate = $value;

        // Handle thousands separators such as "1,234.50".
        if (preg_match('/^-?\d{1,3}(?:,\d{3})+(?:\.\d+)?$/', $candidate) === 1) {
            $candidate = str_replace(',', '', $candidate);
        }

        if (! is_numeric($candidate)) {
            return null;
        }

        $float = (float) $candidate;

        if (! is_finite($float)) {
            return null;
        }

        // Whole numbers are rendered without a decimal part ("1.0" -> "1").
        if ($float === (float) (int) $float) {
            return (string) (int) $float;
        }

        $formatted = rtrim(rtrim(number_format($float, 10, '.', ''), '0'), '.');

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    /**
     * Returns an ISO `Y-m-d` string, or null when the value is not a date.
     */
    private function normalizeDate(string $value): ?string
    {
        // Only attempt clearly date-like strings (three numeric groups).
        if (preg_match('/^\d{1,4}[-\/.]\d{1,2}[-\/.]\d{1,4}$/', $value) !== 1) {
            return null;
        }

        foreach (self::DATE_FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            $isClean = $errors === false
                || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);

            if ($date !== false && $isClean) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
