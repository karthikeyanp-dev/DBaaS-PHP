<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

/**
 * Enquiries are an admin matter: they hold what visitors told us, CVs among it. Phase 4 lists them, shows one and gives
 * its file; status, notes, the spreadsheet and deleting come in Phase 6 (BUILD-PLAN.md), so they are refused until then.
 * An admin's finished code step is checked by the 'admin' middleware before any of this.
 */
class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && ! $user->isSwitchedOff();
    }

    public function view(User $user, Submission $submission): bool
    {
        return $this->viewAny($user);
    }

    /** The CV or attachment, as a download. */
    public function download(User $user, Submission $submission): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Submission $submission): bool
    {
        return false;
    }

    public function delete(User $user, Submission $submission): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Submission $submission): bool
    {
        return false;
    }

    public function forceDelete(User $user, Submission $submission): bool
    {
        return false;
    }
}
