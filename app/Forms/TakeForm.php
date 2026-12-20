<?php

namespace App\Forms;

use App\Cms\FormFields;
use App\Cms\SiteParts;
use App\Media\PrivateFiles;
use App\Models\Delivery;
use App\Models\Document;
use App\Models\PrivateFile;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Takes one form sent to the page that shows it (BUILD-PLAN.md, Phase 4; docs/site-behaviour.md, "Forms"). Which form
 * it is comes from that page's published form section, never from the request. The order of the checks matters: a
 * request from another website and the trap for programs first, then everything the visitor can put right, all at
 * once and the file with it, and only then what counts or costs something (the rate limit, then Turnstile). Then the
 * form is saved with its emails as delivery rows, in one transaction; the emails go out after the answer
 * (App\Forms\Deliveries), so a slow mail server keeps nobody waiting and a failed email never loses an enquiry.
 *
 * Public forms carry no session token, because a kept page is the same for everyone: they are protected by the origin
 * check, the trap, the limit of 8 MB, the rate limit and Turnstile.
 *
 * @phpstan-import-type FormField from FormFields
 * @phpstan-import-type Values from FormAnswer
 */
final class TakeForm
{
    /** A CV of 5 MB and everything around it. A file a little too large gets our own message, not an error. */
    public const int MOST_BYTES = 8 * 1024 * 1024;

    /**
     * @param  array<array-key, mixed>  $section  the page's published form section
     */
    public function take(Request $request, Document $page, array $section): FormAnswer
    {
        $type = in_array($section['formType'] ?? null, FormFields::TYPES, true) ? (string) $section['formType'] : 'contact';
        if (! self::fromThisSite($request)) {
            return FormAnswer::refused('failed', 403);
        }

        $contents = SiteParts::contents(true);
        $wording = $contents['wording'] ?? [];
        $forms = is_array($wording['forms'] ?? null) ? $wording['forms'] : [];
        $messages = is_array($forms['messages'] ?? null) ? $forms['messages'] : [];
        $sources = FormSources::of();
        $fields = FormFields::of($type, is_string($section['consentLabel'] ?? null) ? $section['consentLabel'] : '', $wording,
            $sources['services'], $sources['certificates'], FormSources::openRoles(), taking: true);
        $fileField = array_values(array_filter($fields, fn (array $field): bool => $field['kind'] === 'file'))[0] ?? null;

        // Larger than a form of ours can be: PHP may not even have read it.
        if ((int) $request->server('CONTENT_LENGTH', '0') > self::MOST_BYTES) {
            return $fileField === null
                ? FormAnswer::refused('failed', 413)
                : new FormAnswer(413, problems: [$fileField['name'] => FormCheck::say($messages, 'fileSize', $fileField, FormFile::MAX_MEGABYTES)]);
        }

        /** @var array<string, mixed> $sent */
        $sent = $request->request->all();
        $website = $sent['website'] ?? '';
        if (! is_string($website) || trim($website) !== '') {
            return FormAnswer::refused('spam', 422);
        }

        ['answers' => $answers, 'problems' => $problems] = FormCheck::run($fields, $sent, $request->allFiles(), $messages);
        $values = self::values($answers);

        // A role that closed while the visitor was writing is kept by its name; one that never was is refused.
        $closed = [];
        foreach ($fields as $field) {
            $answer = $answers[$field['name']] ?? null;
            if (! ($field['mayBeGone'] ?? false) || ! is_string($answer) || $answer === ''
                || in_array($answer, array_column($field['options'] ?? [], 'value'), true)) {
                continue;
            }
            $title = FormSources::roleTitle($answer);
            if ($title === null) {
                $problems[$field['name']] = FormCheck::say($messages, 'choose', $field);
            } else {
                $closed[$field['name']] = $title;
            }
        }

        $file = $fileField !== null ? ($answers[$fileField['name']] ?? null) : null;
        if ($fileField !== null && $file instanceof UploadedFile && ! isset($problems[$fileField['name']])
            && ! FormFile::matches((string) $file->getRealPath(), (string) FormFile::endingOf($file->getClientOriginalName()))) {
            $problems[$fileField['name']] = FormCheck::say($messages, 'fileType', $fileField);
        }

        if ($problems !== []) {
            return new FormAnswer(422, problems: self::inFormOrder($fields, $problems), values: $values);
        }

        if (! FormLimit::allows(VisitorAddress::of($request))) {
            return new FormAnswer(429, reason: 'rateLimit', values: $values);
        }
        $token = $sent['cf-turnstile-response'] ?? '';
        if (! Turnstile::passes(is_string($token) ? $token : '')) {
            return new FormAnswer(422, reason: 'spam', values: $values);
        }

        $submission = $this->save($type, $fields, $answers, $closed, $page, $file instanceof UploadedFile ? $file : null, $contents);

        return new FormAnswer(200, done: true, submission: $submission);
    }

    /**
     * False for a request that another website made the browser send. The browser's own Sec-Fetch-Site counts where
     * it is sent; otherwise the Origin must name this host.
     */
    public static function fromThisSite(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if (is_string($site) && $site !== '') {
            return $site === 'same-origin';
        }
        $origin = (string) $request->headers->get('Origin', '');
        $host = parse_url($origin, PHP_URL_HOST);
        $port = parse_url($origin, PHP_URL_PORT);

        return is_string($host) && $host !== ''
            && strtolower($host.($port !== null ? ":{$port}" : '')) === strtolower($request->getHttpHost());
    }

    /**
     * @param  list<FormField>  $fields
     * @param  array<string, mixed>  $answers
     * @param  array<string, string>  $closed  the names of roles that closed, by field
     * @param  array<string, array<array-key, mixed>>  $contents  the published company details and words
     */
    private function save(string $type, array $fields, array $answers, array $closed, Document $page, ?UploadedFile $upload, array $contents): Submission
    {
        $text = fn (string $name): string => is_string($answers[$name] ?? null) ? $answers[$name] : '';
        $tick = array_values(array_filter($fields, fn (array $field): bool => $field['kind'] === 'tick'))[0] ?? null;
        $stored = null;

        try {
            return DB::transaction(function () use ($type, $fields, $answers, $closed, $page, $upload, $contents, $text, $tick, &$stored): Submission {
                if ($upload !== null) {
                    $ending = (string) FormFile::endingOf($upload->getClientOriginalName());
                    $stored = (new PrivateFiles)->storeForm(
                        (string) $upload->getRealPath(),
                        FormFile::cleanName($upload->getClientOriginalName(), $ending),
                        $type === 'cv' ? 'cv' : 'attachment',
                        $ending,
                    );
                }

                $submission = new Submission;
                $submission->kind = $type;
                $submission->name = mb_substr($text('fullName') !== '' ? $text('fullName') : trim($text('firstName').' '.$text('lastName')), 0, 200);
                $submission->email = mb_substr($text('email'), 0, 254);
                $submission->answers = self::inWords($fields, $answers, $closed);
                $submission->ticked_words = $tick !== null ? $tick['label'] : null;
                $submission->ticked_means = $tick !== null ? ($tick['means'] ?? 'consent') : null;
                $submission->private_file_id = $stored?->id;
                $submission->page = Document::address($page->live_slug);
                $submission->save();

                $this->addDeliveries($submission, $contents);

                return $submission;
            });
        } catch (Throwable $failed) {
            if ($stored instanceof PrivateFile) {
                File::deleteDirectory(PrivateFiles::root().'/'.$stored->id);
            }

            throw $failed;
        }
    }

    /**
     * The emails of a submission: to the team when somebody is set to get this form, and to the visitor when its words
     * are there. Without a recipient the enquiry is only stored, and that is logged.
     *
     * @param  array<string, array<array-key, mixed>>  $contents
     */
    private function addDeliveries(Submission $submission, array $contents): void
    {
        $recipients = Document::query()->where('kind', 'recipients')->whereNull('deleted_at')->whereNotNull('published')
            ->orderBy('created_at')->orderBy('id')->first()->published ?? [];
        $team = trim(is_string($recipients[FormEmails::NAMES[$submission->kind]] ?? null) ? $recipients[FormEmails::NAMES[$submission->kind]] : '');

        if ($team !== '' && FormCheck::isEmail($team)) {
            Delivery::query()->create(['submission_id' => $submission->id, 'recipient' => 'team', 'to_address' => $team]);
        } else {
            Log::warning("Nobody is set to receive the {$submission->kind} form, so enquiry {$submission->id} is only stored.");
        }

        if (FormEmails::visitor($submission, $contents['wording'] ?? [], $contents['site'] ?? []) !== null) {
            Delivery::query()->create(['submission_id' => $submission->id, 'recipient' => 'visitor', 'to_address' => $submission->email]);
        }
    }

    /**
     * The answers in the order of the form and in the words the visitor saw. Empty ones, the file and the tick box are
     * left out; a role that closed is kept by its name.
     *
     * @param  list<FormField>  $fields
     * @param  array<string, mixed>  $answers
     * @param  array<string, string>  $closed
     * @return list<array{field: string, label: string, value: string|list<string>}>
     */
    private static function inWords(array $fields, array $answers, array $closed): array
    {
        $words = [];
        foreach ($fields as $field) {
            $answer = $answers[$field['name']] ?? null;
            if (in_array($field['kind'], ['file', 'tick'], true) || $answer === null || $answer === '' || $answer === []) {
                continue;
            }
            $value = $answer;
            if ($field['kind'] === 'select' && is_string($answer)) {
                $chosen = array_values(array_filter($field['options'] ?? [], fn (array $option): bool => $option['value'] === $answer))[0] ?? null;
                $value = $chosen['label'] ?? $closed[$field['name']] ?? $answer;
            }
            if (is_string($value) || (is_array($value) && array_is_list($value))) {
                /** @var string|list<string> $value */
                $words[] = ['field' => $field['name'], 'label' => $field['label'], 'value' => $value];
            }
        }

        return $words;
    }

    /**
     * @param  list<FormField>  $fields
     * @param  array<string, string>  $problems
     * @return array<string, string>
     */
    private static function inFormOrder(array $fields, array $problems): array
    {
        $ordered = [];
        foreach ($fields as $field) {
            if (isset($problems[$field['name']])) {
                $ordered[$field['name']] = $problems[$field['name']];
            }
        }

        return $ordered;
    }

    /**
     * What was sent, tidied, to put back into the form when the page is drawn again: never the file.
     *
     * @param  array<string, mixed>  $answers
     * @return Values
     */
    private static function values(array $answers): array
    {
        $values = [];
        foreach ($answers as $name => $answer) {
            if (is_string($answer) || is_bool($answer)) {
                $values[$name] = $answer;
            } elseif (is_array($answer) && array_is_list($answer)) {
                $values[$name] = array_values(array_filter($answer, 'is_string'));
            }
        }

        return $values;
    }
}
