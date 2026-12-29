/** Mirrors the server's `ChangeType` enum (`app/Enums/ChangeType.php`). */
export type ChangeType = 'added' | 'removed' | 'modified' | 'unchanged';

/** Mirrors `comparisons.status`; everything but `completed` belongs to Phase Two. */
export type ComparisonStatus =
    | 'pending'
    | 'processing'
    | 'completed'
    | 'failed';

/** The persisted shape of `comparisons.comparison_options` (see `NormalizationOptions`). */
export type ComparisonOptions = {
    trim_whitespace: boolean;
    empty_as_null: boolean;
    normalize_numbers: boolean;
    normalize_dates: boolean;
};

/** One record's outcome, as stored in `comparison_results`. */
export type ComparisonResult = {
    id: number;
    comparison_id: number;
    record_key: string;
    change_type: ChangeType;
    old_values: Record<string, string | null> | null;
    new_values: Record<string, string | null> | null;
    changed_fields: string[] | null;
    created_at: string;
    updated_at: string;
};

/** A stored comparison and the fields the dashboard and history screens read. */
export type Comparison = {
    id: number;
    user_id: number;
    name: string;
    identifier_column: string;
    status: ComparisonStatus;
    comparison_options: ComparisonOptions;
    old_file_name: string;
    new_file_name: string;
    total_added: number;
    total_removed: number;
    total_modified: number;
    total_unchanged: number;
    created_at: string;
    updated_at: string;
};
