<?php

namespace App\Jobs;

use App\Enums\ComparisonStatus;
use App\Models\Comparison;
use App\Services\Changelith\ComparisonException;
use App\Services\Changelith\ComparisonRunner;
use App\Services\Changelith\CsvParseException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs a started comparison off the request (G1).
 *
 * The HTTP request only validates the configuration, creates a `pending`
 * comparison and archives its uploads; this job does the parsing, matching and
 * result writing, so a large file pair never has to finish inside a web
 * request. It owns the status lifecycle: processing → completed, or failed
 * with a reason the owner can read.
 */
final class RunComparison implements ShouldQueue
{
    use Queueable;

    /** A single attempt: retries and back-off are a later milestone (G2). */
    public int $tries = 1;

    public function __construct(public Comparison $comparison) {}

    public function handle(ComparisonRunner $runner): void
    {
        $this->comparison->update(['status' => ComparisonStatus::Processing]);

        try {
            $runner->execute($this->comparison);
        } catch (ComparisonException|CsvParseException $exception) {
            // Both carry messages written for the person who uploaded the files.
            $this->markFailed($exception->getMessage());
        }
    }

    /**
     * Called by the worker when the job died outside `handle` — a killed
     * process, a timeout, or an unexpected error. The exception itself is
     * already logged by the queue; the owner gets a sentence, not a stack trace.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markFailed('The comparison could not be completed. Please try again.');
    }

    private function markFailed(string $reason): void
    {
        $this->comparison->update([
            'status' => ComparisonStatus::Failed,
            'failure_reason' => $reason,
        ]);
    }
}
