<?php

namespace App\Models;

use App\Enums\ChangeType;
use Database\Factories\ComparisonResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $comparison_id
 * @property string $record_key
 * @property ChangeType $change_type
 * @property array<string, string|null>|null $old_values
 * @property array<string, string|null>|null $new_values
 * @property array<int, string>|null $changed_fields
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'comparison_id',
    'record_key',
    'change_type',
    'old_values',
    'new_values',
    'changed_fields',
])]
class ComparisonResult extends Model
{
    /** @use HasFactory<ComparisonResultFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'change_type' => ChangeType::class,
            'old_values' => 'array',
            'new_values' => 'array',
            'changed_fields' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Comparison, $this>
     */
    public function comparison(): BelongsTo
    {
        return $this->belongsTo(Comparison::class);
    }
}
