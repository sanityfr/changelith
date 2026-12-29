<?php

namespace App\Http\Requests\Comparisons;

use App\Rules\ValidCsvFile;
use Illuminate\Foundation\Http\FormRequest;

class StoreComparisonUploadRequest extends FormRequest
{
    /**
     * The route is behind the "auth" middleware, so any caller may upload.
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
        $maxKilobytes = (int) config('changelith.max_file_size_kb');

        return [
            'old_file' => ['required', 'file', 'max:'.$maxKilobytes, new ValidCsvFile],
            'new_file' => ['required', 'file', 'max:'.$maxKilobytes, new ValidCsvFile],
        ];
    }

    /**
     * Friendlier names in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'old_file' => 'old file',
            'new_file' => 'new file',
        ];
    }
}
