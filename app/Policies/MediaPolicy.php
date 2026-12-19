<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * Pictures & files: editors and admins may see the files and upload new ones. Replacing, putting back earlier versions
 * and deleting come in Phase 6, with "where is this used" (BUILD-PLAN.md).
 */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isSwitchedOff();
    }

    public function create(User $user): bool
    {
        return ! $user->isSwitchedOff();
    }

    public function view(User $user, Media $media): bool
    {
        return false;
    }

    public function update(User $user, Media $media): bool
    {
        return false;
    }

    public function delete(User $user, Media $media): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
