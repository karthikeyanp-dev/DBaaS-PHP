<?php

namespace App\Console\Commands;

use App\Forms\Deliveries;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Sends the emails of the forms that are due: those whose first try after the answer did not go, once their wait is
 * over (App\Forms\Deliveries). Cron runs it every minute through the schedule (routes/console.php); it stops when none
 * is left or after 50 seconds, so that two runs never overlap.
 */
#[Signature('forms:send-emails')]
#[Description('Sends the emails of the forms that are due, for at most 50 seconds')]
class SendFormEmails extends Command
{
    public function handle(): int
    {
        $sent = Deliveries::sendDue();
        $this->line($sent === 1 ? '1 email sent.' : "{$sent} emails sent.");

        return self::SUCCESS;
    }
}
