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
 * Runs a started comparison off the request (G1, G2).
 *
 * The HTTP request only validates the configuration, creates a `pending`
 * comparison and archives its uploads; this job does the parsing, matching and
 * result writing, so a large file pair never has to finish inside a web
 * request. It owns the status lifecycle: processing → completed, or failed
 * with a reason the owner can read.
 *
 * Failures are split in two (G2). A problem with the configuration — an
 * identifier column that is missing, empty or repeated — fails the same way on
 * every attempt, so it marks the comparison failed here and the job ends
 * cleanly. Anything that might be transient (an archived file that is not
 * readable yet, a dropped connection, a killed worker) is allowed to bubble up
 * so the queue can retry it, and {@see self::failed()} records the reason once
 * the attempts are gone.
 */
final class RunComparison implements ShouldQueue
{
    use Queueable;

    /** How many times the job may run before it is dead-lettered. */
    public int $tries = 3;

    /**
     * Seconds to wait before the second and third attempt.
     *
     * @var list<int>
     */
    public array $backoff = [15, 60];

    /**
     * A comparison deleted while its job was waiting is not a failure: there is
     * nothing left to record or retry, so the job is dropped instead.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Comparison $comparison) {}

    public function handle(ComparisonRunner $runner): void
    {
        $this->comparison->update(['status' => ComparisonStatus::Processing]);

        try {
            $runner->execute($this->comparison);
        } catch (ComparisonException $exception) {
            $this->markFailed($exception->getMessage());
        }
    }

    /**
     * Called by the worker when the job died outside `handle` — a killed
     * process, a timeout, or an unexpected error — or when the last attempt
     * threw. The exception itself is already logged by the queue; the owner
     * gets a sentence, not a stack trace.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markFailed(match (true) {
            $exception instanceof CsvParseException,
            $exception instanceof ComparisonException => $exception->getMessage(),
            default => 'The comparison could not be completed after several attempts. Please try again.',
        });
    }

    private function markFailed(string $reason): void
    {
        $this->comparison->update([
            'status' => ComparisonStatus::Failed,
            'failure_reason' => $reason,
            'progress_phase' => null,
            'progress_current' => 0,
            'progress_total' => 0,
        ]);
    }
}
