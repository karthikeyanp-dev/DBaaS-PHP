<?php

namespace App\Auth;

use Filament\Auth\Notifications\ResetPassword;

/**
 * Filament's password-reset email, sent as soon as the page has answered instead of waiting in the queue
 * (docs/decisions.md, "Sign-in and people").
 *
 * Filament queues this email, and a shared host has no queue worker: the database queue would keep it for ever. A
 * synchronous send is not the answer either, because the page answers an address nobody has just as quickly as one that
 * has an account (Filament holds every answer to 200 ms, `auth.timebox_duration`), and an SMTP conversation can take
 * longer than that, which would tell an outsider who has an account. The `deferred` connection runs the send after the
 * answer has gone out, with no worker and no cron job. If it fails, the failure is reported to the log; the person asks
 * again (three emails an hour, App\Filament\Auth\RequestReset).
 *
 * AppServiceProvider makes Filament use this class in place of its own.
 */
final class ResetPasswordNotification extends ResetPassword
{
    public function __construct(#[\SensitiveParameter] string $token)
    {
        parent::__construct($token);

        $this->onConnection('deferred');
    }
}
