<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ends every session a person has, on every computer: sessions are kept in the database (BUILD-PLAN.md, "Security").
 * Used when a password is reset; switching off and "New authenticator app" (Phase 6) use it too.
 */
final class SignOutEverywhere
{
    public static function person(User $person): void
    {
        $table = config('session.table');

        DB::table(is_string($table) ? $table : 'sessions')
            ->where('user_id', $person->getKey())
            ->delete();
    }
}
