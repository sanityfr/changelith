<?php

namespace App\Rules;

use App\Services\Changelith\CsvParseException;
use App\Services\Changelith\CsvParserService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Checks that an uploaded file really is a CSV we can compare: it must parse
 * into a header row plus data rows, and it must not exceed the configured row
 * limit.
 *
 * The row limit keeps a synchronous comparison (ADR-04) inside one request; the
 * file-size limit is enforced separately by the "max" rule on the request. The
 * parser is the authority on "is this a CSV" — a file that cannot be read or has
 * no header row is rejected rather than silently accepted.
 */
final class ValidCsvFile implements ValidationRule
{
    public function __construct(
        private readonly ?int $maxRows = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('The :attribute must be an uploaded file.');

            return;
        }

        try {
            $parsed = (new CsvParserService)->parse($value->getRealPath());
        } catch (CsvParseException) {
            $fail('The :attribute could not be read as a CSV file.');

            return;
        }

        $maxRows = $this->maxRows ?? (int) config('changelith.max_rows');

        if ($parsed->rowCount() > $maxRows) {
            $fail('The :attribute has :rows rows, which is more than the :max row limit.')
                ->translate(['rows' => $parsed->rowCount(), 'max' => $maxRows]);
        }
    }
}
