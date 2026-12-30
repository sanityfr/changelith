<?php

namespace App\Models;

use App\Enums\ComparisonPhase;
use App\Enums\ComparisonStatus;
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
 * @property ComparisonStatus $status
 * @property string|null $failure_reason
 * @property string|null $share_token
 * @property ComparisonPhase|null $progress_phase
 * @property int $progress_current
 * @property int $progress_total
 * @property array<string, mixed> $comparison_options
 * @property list<string>|null $compared_columns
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
    'failure_reason',
    'share_token',
    'progress_phase',
    'progress_current',
    'progress_total',
    'comparison_options',
    'compared_columns',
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
            'status' => ComparisonStatus::class,
            'progress_phase' => ComparisonPhase::class,
            'comparison_options' => 'array',
            'compared_columns' => 'array',
            'progress_current' => 'integer',
            'progress_total' => 'integer',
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

    /**
     * The fields the dashboard and the history list show for one comparison.
     *
     * @return array<string, mixed>
     */
    public function toListPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'identifier_column' => $this->identifier_column,
            'status' => $this->status->value,
            'old_file_name' => $this->old_file_name,
            'new_file_name' => $this->new_file_name,
            'total_added' => $this->total_added,
            'total_removed' => $this->total_removed,
            'total_modified' => $this->total_modified,
            'total_unchanged' => $this->total_unchanged,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
