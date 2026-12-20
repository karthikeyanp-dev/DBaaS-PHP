<?php

// Artisan commands defined as closures, and the schedule cron runs every minute (php dbaas/artisan schedule:run).
// Backups and clean-ups are added here in the phases that build them.
//
// The schedule runs its work in cron's own process (Schedule::call), not as a second program, because a cPanel host
// may not let PHP start one (proc_open).

use App\Forms\Deliveries;
use Illuminate\Support\Facades\Schedule;

// The emails of the forms whose first try did not go. A run lasts at most 50 seconds; should one die, the next may
// start two minutes later.
Schedule::call(fn () => Deliveries::sendDue())
    ->name('forms:send-emails')
    ->everyMinute()
    ->withoutOverlapping(2);
