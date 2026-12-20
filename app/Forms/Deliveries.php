<?php

namespace App\Forms;

use App\Cms\SiteParts;
use App\Models\Delivery;
use App\Models\Submission;
use Illuminate\Mail\Message;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the emails of the forms (BUILD-PLAN.md, architecture 6). Each email is a delivery row, saved with its
 * submission. The first try runs right after the answer has gone to the visitor; whatever fails is tried again by cron
 * every minute (php artisan forms:send-emails), each email on its own, with longer waits between tries, for one day.
 * Then it stays "failed", and the enquiry and the dashboard say so.
 *
 * A row is taken before it is sent (locked_until), so the first try and cron never send the same email twice; a
 * process that dies while sending lets go of it after two minutes. Nothing the visitor typed goes to the log: only the
 * id of the enquiry and the kind of the problem.
 */
final class Deliveries
{
    /** Minutes to wait after each failed try; after the last one, every hour until a day has passed. */
    public const array WAITS = [1, 2, 5, 10, 15, 30, 60];

    public const int GIVE_UP_HOURS = 24;

    private const int HOLD_SECONDS = 120;

    /** Tries the emails of one submission now: the first try, after the answer has gone out. */
    public static function tryNow(Submission $submission): void
    {
        foreach (Delivery::query()->where('submission_id', $submission->id)->where('state', Delivery::WAITING)->orderBy('id')->pluck('id') as $id) {
            self::attempt((int) $id);
        }
    }

    /**
     * Tries every email that is due, one at a time, until none is left or $seconds have passed, so that cron's runs
     * never pile up.
     *
     * @return int how many were sent
     */
    public static function sendDue(int $seconds = 50): int
    {
        $until = microtime(true) + $seconds;
        $sent = 0;
        $tried = [];

        while (microtime(true) < $until) {
            $id = Delivery::query()->where('state', Delivery::WAITING)
                ->where(fn ($query) => $query->whereNull('next_try_at')->orWhere('next_try_at', '<=', now()))
                ->where(fn ($query) => $query->whereNull('locked_until')->orWhere('locked_until', '<', now()))
                ->whereNotIn('id', $tried)->orderBy('next_try_at')->orderBy('id')->value('id');
            if ($id === null) {
                break;
            }
            $tried[] = (int) $id;
            $sent += self::attempt((int) $id) ? 1 : 0;
        }

        return $sent;
    }

    /** How many emails were given up on: shown on the dashboard. */
    public static function failedCount(): int
    {
        return Delivery::query()->where('state', Delivery::FAILED)->count();
    }

    /** Sends one email if nobody else is sending it. Says whether it went. */
    public static function attempt(int $id): bool
    {
        $now = now();
        $taken = DB::table('deliveries')->where('id', $id)->where('state', Delivery::WAITING)
            ->where(fn ($query) => $query->whereNull('locked_until')->orWhere('locked_until', '<', $now))
            ->update(['locked_until' => $now->copy()->addSeconds(self::HOLD_SECONDS), 'updated_at' => $now]);
        if ($taken !== 1) {
            return false;
        }

        $delivery = Delivery::query()->with('submission')->findOrFail($id);
        $submission = $delivery->submission;
        if ($submission === null) {
            // The enquiry was deleted before its email went: there is nothing left to send.
            $delivery->forceFill(['state' => Delivery::FAILED, 'locked_until' => null, 'last_error' => 'The enquiry was deleted.'])->save();

            return false;
        }

        try {
            $email = self::emailOf($delivery, $submission);
            if ($email === null) {
                // The words of the visitor's email were emptied since: it is not sent, and that is no failure.
                $delivery->forceFill(['state' => Delivery::SKIPPED, 'locked_until' => null, 'last_error' => null])->save();

                return false;
            }
            self::send($delivery->to_address, $email);
        } catch (Throwable $failed) {
            self::failed($delivery, $failed);

            return false;
        }

        $delivery->forceFill([
            'state' => Delivery::SENT,
            'tries' => $delivery->tries + 1,
            'sent_at' => now(),
            'locked_until' => null,
            'last_error' => null,
        ])->save();

        return true;
    }

    /**
     * The email as it is sent now, from the published words, or null for a visitor's email whose words are empty.
     *
     * @return array{subject: string, text: string, html: string, replyTo: string|null}|null
     */
    private static function emailOf(Delivery $delivery, Submission $submission): ?array
    {
        $contents = SiteParts::contents(true);

        return $delivery->recipient === 'team'
            ? FormEmails::team($submission, $contents['wording'] ?? [], (string) config('app.url'))
            : FormEmails::visitor($submission, $contents['wording'] ?? [], $contents['site'] ?? []);
    }

    /** @param  array{subject: string, text: string, html: string, replyTo: string|null}  $email */
    private static function send(string $to, array $email): void
    {
        Mail::send([], [], function (Message $message) use ($to, $email): void {
            $message->to($to)->subject($email['subject'])->html($email['html'])->text($email['text']);
            if ($email['replyTo'] !== null) {
                $message->replyTo($email['replyTo']);
            }
            $message->getSymfonyMessage()->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');
        });
    }

    private static function failed(Delivery $delivery, Throwable $failed): void
    {
        $tries = $delivery->tries + 1;
        // Only the kind of problem and its code: the mail server's words can repeat the address.
        $problem = mb_substr(class_basename($failed).($failed->getCode() !== 0 ? ' '.$failed->getCode() : ''), 0, 200);
        $created = $delivery->created_at ?? now();
        $next = now()->addMinutes(self::WAITS[$tries - 1] ?? 60);
        $givenUp = $next->greaterThan(Carbon::parse($created)->addHours(self::GIVE_UP_HOURS));

        $delivery->forceFill([
            'state' => $givenUp ? Delivery::FAILED : Delivery::WAITING,
            'tries' => $tries,
            'next_try_at' => $givenUp ? null : $next,
            'locked_until' => null,
            'last_error' => $problem,
        ])->save();

        Log::warning(sprintf(
            'The %s email of enquiry %s could not be sent (try %d): %s.%s',
            $delivery->recipient, $delivery->submission_id, $tries, $problem, $givenUp ? ' It is not tried again.' : '',
        ));
    }
}
