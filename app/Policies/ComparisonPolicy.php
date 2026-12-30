<?php

namespace App\Policies;

use App\Models\Comparison;
use App\Models\User;

/**
 * A user may only see their own comparisons (A8).
 *
 * Laravel discovers this policy automatically for {@see Comparison}. It is the
 * single gate every comparison screen and download goes through, so one user's
 * files and results are never reachable by another.
 */
class ComparisonPolicy
{
    public function view(User $user, Comparison $comparison): bool
    {
        return $user->id === $comparison->user_id;
    }

    public function delete(User $user, Comparison $comparison): bool
    {
        return $user->id === $comparison->user_id;
    }

    /**
     * Only the owner may create or revoke the public share link (G6).
     *
     * Sharing is strictly an owner action: a visitor who reaches the results
     * through a shared link can read them, but can never mint or revoke one.
     */
    public function share(User $user, Comparison $comparison): bool
    {
        return $user->id === $comparison->user_id;
    }
}
