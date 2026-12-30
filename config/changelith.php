<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload limits
    |--------------------------------------------------------------------------
    |
    | Changelith compares two CSV files synchronously inside a single request
    | (ADR-04), so both uploads are capped. The size limit is enforced by the
    | "max" validation rule (in kilobytes, as Laravel expects); the row limit
    | is enforced by the ValidCsvFile rule after the file is parsed. Both keep
    | a comparison comfortably inside one request.
    |
    */

    'max_file_size_kb' => (int) env('CHANGELITH_MAX_FILE_SIZE_KB', 10240),

    'max_rows' => (int) env('CHANGELITH_MAX_ROWS', 50000),

    /*
    |--------------------------------------------------------------------------
    | Draft retention
    |--------------------------------------------------------------------------
    |
    | Uploads staged by the wizard live on the private disk under
    | `drafts/{uuid}` until the comparison is run, at which point they are
    | moved into the comparison's own folder. A wizard that is abandoned
    | leaves that folder behind, so a scheduled command
    | (`changelith:prune-drafts`) deletes any draft folder untouched for
    | longer than this window. The window is measured in days.
    |
    */

    'draft_retention_days' => (int) env('CHANGELITH_DRAFT_RETENTION_DAYS', 7),

];
