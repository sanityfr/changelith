<?php

namespace App\Models;

use Database\Factories\ComparisonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $identifier_column
 * @property string $status
 * @property array<string, mixed> $comparison_options
 * @property string $old_file_name
 * @property string $old_file_path
 * @property string $new_file_name
 * @property string $new_file_path
 * @property int $total_added
 * @property int $total_removed
 * @property int $total_modified
 * @property int $total_unchanged
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'name',
    'identifier_column',
    'status',
    'comparison_options',
    'old_file_name',
    'old_file_path',
    'new_file_name',
    'new_file_path',
    'total_added',
    'total_removed',
    'total_modified',
    'total_unchanged',
])]
class Comparison extends Model
{
    /** @use HasFactory<ComparisonFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'comparison_options' => 'array',
            'total_added' => 'integer',
            'total_removed' => 'integer',
            'total_modified' => 'integer',
            'total_unchanged' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ComparisonResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ComparisonResult::class);
    }
}
