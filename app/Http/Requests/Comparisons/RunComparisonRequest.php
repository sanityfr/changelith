<?php

namespace App\Http\Requests\Comparisons;

use App\Rules\ValidIdentifierColumn;
use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the configure step before the comparison is run (B5/B6).
 *
 * The identifier column is checked against the staged files themselves, so a
 * column that is missing, empty, or duplicated is reported on the form rather
 * than failing later inside the engine.
 */
class RunComparisonRequest extends FormRequest
{
    /**
     * The route is behind the "auth" middleware; the draft is session-scoped.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $drafts = app(ComparisonDraftStore::class);
        $draft = $drafts->current();

        // Nothing is staged: the controller sends the user back to upload, so
        // there is no column to validate yet.
        if ($draft === null) {
            return [];
        }

        return [
            'identifier_column' => [
                'required',
                'string',
                new ValidIdentifierColumn(
                    $drafts->absolutePath($draft->old),
                    $drafts->absolutePath($draft->new),
                ),
            ],
            'columns' => ['present', 'array'],
            'columns.*' => ['string'],
            'options' => ['array'],
            'options.trim_whitespace' => ['boolean'],
            'options.empty_as_null' => ['boolean'],
            'options.normalize_numbers' => ['boolean'],
            'options.normalize_dates' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'identifier_column' => 'identifier column',
        ];
    }
}
