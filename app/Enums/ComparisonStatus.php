<?php

namespace App\Enums;

/**
 * The lifecycle of a stored comparison (G1).
 *
 * A comparison is created `Pending`, the queued worker moves it to
 * `Processing` while it parses and compares, and it settles on either
 * `Completed` (results stored) or `Failed` (with a reason the owner can read).
 */
enum ComparisonStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Whether the worker is still expected to finish this comparison.
     */
    public function isInProgress(): bool
    {
        return $this === self::Pending || $this === self::Processing;
    }

    /**
     * Human readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }
}
