<?php

namespace App\Console\Commands;

use App\Services\Changelith\ComparisonDraftStore;
use Illuminate\Console\Command;

/**
 * Deletes comparison drafts abandoned by the upload wizard (G5).
 *
 * A draft moves into its comparison's own folder the moment a run starts, so
 * any folder still under `drafts/` belongs to a wizard the user never finished.
 * Those are removed once they have sat untouched for the configured retention
 * window (see `config/changelith.php`). Scheduled daily in `routes/console.php`.
 */
final class PruneComparisonDrafts extends Command
{
    protected $signature = 'changelith:prune-drafts';

    protected $description = 'Delete comparison drafts abandoned by the upload wizard';

    public function handle(ComparisonDraftStore $drafts): int
    {
        $pruned = $drafts->pruneAbandoned();

        $this->info("Pruned {$pruned} abandoned draft(s).");

        return self::SUCCESS;
    }
}
