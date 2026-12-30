<?php

namespace App\Services\Changelith;

/**
 * The configurable rules that decide whether two cells count as "the same".
 *
 * Options are applied to a value in the order below, and the first rule that
 * recognises the value wins. The defaults already ignore formatting noise
 * (whitespace, blank-versus-missing) but never rewrite data a user might rely
 * on — number and date rewriting are opt-in.
 *
 * | Option | Default | Effect on one cell |
 * | --- | --- | --- |
 * | `trimWhitespace` | `true` | Removes leading/trailing whitespace before any other rule, so `"  Alice  "` equals `"Alice"` and a whitespace-only cell becomes `""`. |
 * | `emptyAsNull` | `true` | Treats an empty string (after trimming) as a missing value, so a blank cell equals an absent one. Turn it off to keep `""` distinct from `null`. |
 * | `normalizeNumbers` | `false` | Rewrites recognised numbers to a canonical form — a leading/trailing currency symbol removed, thousands separators dropped, insignificant zeros trimmed, an accounting `(1,234.50)` read as negative — so `"$1,000"`, `1,000`, `1000` and `1.0` are equal and `1.234,50` equals `1234.5`. Values that are not numbers are returned unchanged. |
 * | `normalizeDates` | `false` | Rewrites date-like values (groups separated by `-`, `/` or `.`) to ISO `Y-m-d`, so `2024-01-02`, `02/01/2024`, `2024.01.02` and `02/01/24` are equal. A timestamp is reduced to the day it falls on, so `2024-01-02 13:45` equals `2024-01-02`. Day-first is tried before month-first; non-dates and impossible dates are returned unchanged. |
 *
 * These are persisted (as JSON) inside `comparisons.comparison_options` so a
 * stored comparison can always be explained or repeated. See {@see CsvNormalizerService}
 * for the implementation and C7 in the roadmap.
 */
final readonly class NormalizationOptions
{
    public function __construct(
        /** Remove leading/trailing whitespace before comparing; a whitespace-only cell becomes empty. */
        public bool $trimWhitespace = true,
        /** Treat an empty string (after trimming) as equivalent to a missing value (null). */
        public bool $emptyAsNull = true,
        /** Compare numbers by value: `$1,000`, `1,000`, `1000` and `1.0` are equal. */
        public bool $normalizeNumbers = false,
        /** Compare dates by day: `2024-01-02`, `02/01/2024`, `2024.01.02` and `02/01/24` are equal. */
        public bool $normalizeDates = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            trimWhitespace: (bool) ($data['trim_whitespace'] ?? true),
            emptyAsNull: (bool) ($data['empty_as_null'] ?? true),
            normalizeNumbers: (bool) ($data['normalize_numbers'] ?? false),
            normalizeDates: (bool) ($data['normalize_dates'] ?? false),
        );
    }

    /**
     * @return array<string, bool>
     */
    public function toArray(): array
    {
        return [
            'trim_whitespace' => $this->trimWhitespace,
            'empty_as_null' => $this->emptyAsNull,
            'normalize_numbers' => $this->normalizeNumbers,
            'normalize_dates' => $this->normalizeDates,
        ];
    }
}
