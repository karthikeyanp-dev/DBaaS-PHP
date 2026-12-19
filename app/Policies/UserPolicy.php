<?php

namespace App\Policies;

use App\Models\User;

/**
 * People are an admin matter. Phase 1 only lists them; inviting, switching off and on, the role and "New authenticator
 * app" come in Phase 6 (BUILD-PLAN.md), so everything else is refused until then.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && ! $user->isSwitchedOff();
    }

    public function view(User $user, User $person): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $person): bool
    {
        return false;
    }

    public function delete(User $user, User $person): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, User $person): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $person): bool
    {
        return false;
    }
}
