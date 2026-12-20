<?php

namespace App\Forms;

use App\Models\Submission;

/**
 * The two emails of a form, from the words of the website (docs/site-behaviour.md, "Email"): one to the team, one to the
 * visitor. Both in plain text and HTML. Placeholders are filled in one pass, so a value that holds "{company}" stays as
 * it is, and subjects are one line of 200 characters at most.
 *
 * The addresses are chosen when the form is saved (App\Forms\TakeForm): the team's from "Who gets the forms", never
 * from the request.
 *
 * @phpstan-type Email array{subject: string, text: string, html: string, replyTo: string|null}
 */
final class FormEmails
{
    /** What each kind of form is called in "Who gets the forms" and in the words of the emails. */
    public const array NAMES = [
        'contact' => 'contact',
        'quote' => 'quote',
        'certificate-request' => 'certificate',
        'cv' => 'cv',
    ];

    /**
     * For the team: everything that was filled in, in the order of the form with its labels, then the page, the note
     * about a file, the message, and a link to the enquiry in the admin. The file stays there. Answering it answers the
     * visitor.
     *
     * @param  array<string, mixed>  $wording  the published words of the website
     * @return Email
     */
    public static function team(Submission $submission, array $wording, string $siteAddress): array
    {
        $words = self::group(self::group($wording, 'emails'), 'notification');
        $name = self::NAMES[$submission->kind] ?? 'contact';

        $message = null;
        $rows = [];
        foreach ($submission->answers as $answer) {
            $value = implode(', ', (array) $answer['value']);
            if ($answer['field'] === 'message') {
                $message = [$answer['label'], implode("\n", (array) $answer['value'])];
            } else {
                $rows[] = [$answer['label'], $value];
            }
        }
        $sourcePage = trim(self::text($words, 'sourcePage'));
        if ($submission->page !== null && $sourcePage !== '') {
            $rows[] = [$sourcePage, $submission->page];
        }

        $intro = trim(self::text($words, 'intro'));
        $note = $submission->private_file_id !== null ? trim(self::text($words, 'attachment')) : '';
        $link = rtrim($siteAddress, '/').'/admin/enquiries/'.$submission->id;
        $linkWords = trim(self::text($words, 'openInAdmin'));
        $subject = self::subject(self::text($words, "{$name}Subject"), ['{name}' => $submission->name]);

        $text = implode("\n\n", array_filter([
            $intro,
            implode("\n", array_map(fn (array $row): string => "{$row[0]}: {$row[1]}", $rows)),
            $note,
            $message !== null ? "{$message[0]}:\n{$message[1]}" : '',
            $linkWords !== '' ? "{$linkWords}: {$link}" : $link,
        ], fn (string $part): bool => $part !== ''));

        $html = implode("\n", array_filter([
            $intro !== '' ? self::paragraph($intro) : '',
            $rows !== [] ? '<table cellpadding="4">'.implode('', array_map(
                fn (array $row): string => '<tr><th align="left" valign="top">'.e($row[0]).'</th><td>'.e($row[1]).'</td></tr>',
                $rows,
            )).'</table>' : '',
            $note !== '' ? self::paragraph($note) : '',
            $message !== null ? '<p><strong>'.e($message[0]).'</strong></p>'.self::paragraph($message[1]) : '',
            '<p><a href="'.e($link).'">'.e($linkWords !== '' ? $linkWords : $link).'</a></p>',
        ], fn (string $part): bool => $part !== ''));

        return ['subject' => $subject !== '' ? $subject : self::subject($submission->name, []), 'text' => $text, 'html' => $html, 'replyTo' => $submission->email];
    }

    /**
     * For the visitor: a short thank-you with nothing of what they typed but their name, and not even that when it
     * looks like a link or is longer than 80 characters, so that it cannot carry an advertisement to a stranger. Null
     * when its subject or text is empty.
     *
     * @param  array<string, mixed>  $wording  the published words of the website
     * @param  array<string, mixed>  $site  the published company details
     * @return Email|null
     */
    public static function visitor(Submission $submission, array $wording, array $site): ?array
    {
        $words = self::group(self::group($wording, 'emails'), 'confirmation');
        $name = self::NAMES[$submission->kind] ?? 'contact';
        $company = trim(self::text($site, 'companyName'));
        $body = trim(self::text($words, "{$name}Body"));
        $subject = self::subject(self::text($words, "{$name}Subject"), ['{company}' => $company]);
        if ($subject === '' || $body === '') {
            return null;
        }

        $parts = array_values(array_filter(array_map('trim', [
            self::nameIsFine($submission->name)
                ? strtr(self::text($words, 'greeting'), ['{name}' => $submission->name])
                : self::text($words, 'greetingNoName'),
            strtr($body, ['{company}' => $company]),
            strtr(self::text($words, 'signOff'), ['{company}' => $company]),
        ]), fn (string $part): bool => $part !== ''));

        $replyTo = trim(self::text($site, 'email'));

        return [
            'subject' => $subject,
            'text' => implode("\n\n", $parts),
            'html' => implode("\n", array_map(self::paragraph(...), $parts)),
            'replyTo' => $replyTo !== '' ? $replyTo : null,
        ];
    }

    /** Whether the visitor's email may greet them by name. */
    public static function nameIsFine(string $name): bool
    {
        return $name !== '' && mb_strlen($name) <= 80 && preg_match('#[/\\\\@]|www\.|\.[a-z]{2,}#i', $name) !== 1;
    }

    /** @param  array<string, string>  $values */
    private static function subject(string $words, array $values): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', strtr($words, $values)) ?? ''), 0, 200);
    }

    private static function paragraph(string $text): string
    {
        return '<p>'.nl2br(e($text), false).'</p>';
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function group(array $values, string $name): array
    {
        /** @var array<string, mixed> */
        return is_array($values[$name] ?? null) ? $values[$name] : [];
    }

    /** @param  array<string, mixed>  $values */
    private static function text(array $values, string $name): string
    {
        return is_string($values[$name] ?? null) ? $values[$name] : '';
    }
}
