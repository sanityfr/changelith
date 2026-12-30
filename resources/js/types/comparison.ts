/** Mirrors the server's `ChangeType` enum (`app/Enums/ChangeType.php`). */
export type ChangeType = 'added' | 'removed' | 'modified' | 'unchanged';

/** Mirrors `comparisons.status`; everything but `completed` belongs to Phase Two. */
export type ComparisonStatus =
    | 'pending'
    | 'processing'
    | 'completed'
    | 'failed';

/**
 * Mirrors the server's `ComparisonPhase` enum (`app/Enums/ComparisonPhase.php`):
 * the step a queued run is currently on, shown alongside real row counts (G3).
 * A `null` phase means the run is still preparing and has no counter yet.
 */
export type ComparisonPhase = 'comparing' | 'storing';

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

/** One uploaded file as described on the configure step. */
export type ComparisonPreviewFile = {
    name: string;
    size: number;
    headers: string[];
    sample_rows: (string | null)[][];
    row_count: number;
    column_count: number;
    malformed_count: number;
    encoding: string;
};

/** The two staged files plus the structure differences between them. */
export type ComparisonPreview = {
    old: ComparisonPreviewFile;
    new: ComparisonPreviewFile;
    common_columns: string[];
    columns_only_in_old: string[];
    columns_only_in_new: string[];
};

/** One result row as sent to the results screen. */
export type ComparisonResultRow = {
    id: number;
    record_key: string;
    change_type: ChangeType;
    old_values: Record<string, string | null> | null;
    new_values: Record<string, string | null> | null;
    changed_fields: string[] | null;
};

/** One link in a Laravel length-aware paginator. */
export type PaginatorLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/** A Laravel length-aware paginator payload. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginatorLink[];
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

/** One row in the dashboard's recent list or the comparison history. */
export type ComparisonListItem = {
    id: number;
    name: string;
    identifier_column: string;
    status: ComparisonStatus;
    old_file_name: string;
    new_file_name: string;
    total_added: number;
    total_removed: number;
    total_modified: number;
    total_unchanged: number;
    created_at: string | null;
};

/** The dashboard's aggregate counters across every comparison a user has run. */
export type DashboardStats = {
    comparisons: number;
    records: number;
    added: number;
    removed: number;
    modified: number;
    unchanged: number;
};
