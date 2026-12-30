<?php

namespace App\Enums;

/**
 * The step a queued comparison is currently on (G3).
 *
 * Reporting a *named* phase alongside real row counts is what keeps the
 * progress honest: the UI can say "Comparing records 1,200 / 5,000" without
 * inventing a percentage, and a phase with no counter yet ("preparing") is
 * represented by a null phase rather than a fake value.
 */
enum ComparisonPhase: string
{
    /** Normalizing and indexing the records of both files. */
    case Comparing = 'comparing';

    /** Writing the classified records to `comparison_results`. */
    case Storing = 'storing';
}
