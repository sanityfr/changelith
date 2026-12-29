<?php

namespace App\Enums;

enum ChangeType: string
{
    case Added = 'added';
    case Removed = 'removed';
    case Modified = 'modified';
    case Unchanged = 'unchanged';

    /**
     * Human readable label for the change.
     */
    public function label(): string
    {
        return match ($this) {
            self::Added => 'Added',
            self::Removed => 'Removed',
            self::Modified => 'Modified',
            self::Unchanged => 'Unchanged',
        };
    }
}
