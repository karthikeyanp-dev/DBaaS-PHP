<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * Pages in the editor: editors and admins who are not switched off may open, change and publish them. Changing the
 * address of a live page and deleting a live page are for admins only; they come with the page settings in Phase 5.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return ! $user->isSwitchedOff();
    }

    public function update(User $user, Document $document): bool
    {
        return ! $user->isSwitchedOff();
    }

    public function publish(User $user, Document $document): bool
    {
        return ! $user->isSwitchedOff();
    }
}
