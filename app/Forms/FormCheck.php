<?php

namespace App\Forms;

use App\Cms\FormFields;
use Illuminate\Http\UploadedFile;

/**
 * Reads what was sent for the fields of a form and finds everything wrong with it, one message per field, the file
 * included (docs/site-behaviour.md, "Rules for every field"). The same rules run in the browser (resources/js/forms.ts)
 * from the same description (App\Cms\FormFields); this one is the one that counts, and only it looks into the file.
 *
 * What was sent is tidied first: a line loses its control characters and line breaks, which could otherwise add to an
 * email's header; a message keeps its line breaks, each one character; everything is trimmed.
 *
 * @phpstan-import-type FormField from FormFields
 *
 * @phpstan-type Answer string|list<string>|bool|UploadedFile|null
 */
final class FormCheck
{
    /**
     * @param  list<FormField>  $fields
     * @param  array<string, mixed>  $sent  the fields as the request has them
     * @param  array<string, mixed>  $files  the files as the request has them
     * @param  array<string, mixed>  $messages  the words of wording.forms.messages
     * @return array{answers: array<string, Answer>, problems: array<string, string>}
     */
    public static function run(array $fields, array $sent, array $files, array $messages): array
    {
        $answers = [];
        foreach ($fields as $field) {
            $answers[$field['name']] = self::read($field, $sent, $files);
        }

        $problems = [];
        foreach ($fields as $field) {
            $problem = self::problemWith($field, $answers, $messages);
            if ($problem !== null) {
                $problems[$field['name']] = $problem;
            }
        }

        return ['answers' => $answers, 'problems' => $problems];
    }

    /** One line: control characters and line breaks become one space. */
    public static function oneLine(string $value): string
    {
        return trim(preg_replace('/[\p{Cc}\x{2028}\x{2029}]+/u', ' ', mb_scrub($value, 'UTF-8')) ?? '');
    }

    /** Several lines: each line break is one character, other control characters go. */
    public static function severalLines(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", mb_scrub($value, 'UTF-8'));

        return trim(preg_replace('/[^\P{Cc}\n\t]/u', '', $value) ?? '');
    }

    /** Deliberately simple: one @, a dot after it, and nothing that could end the address in an email's header. */
    public static function isEmail(string $value): bool
    {
        return preg_match('/^[^\s@,;:<>()\[\]\\\\"]+@[^\s@,;:<>()\[\]\\\\"]+\.[^\s@,;:<>()\[\]\\\\".]{2,}$/u', $value) === 1
            && preg_match('/\.\.|^\.|\.@|@[.-]/', $value) !== 1;
    }

    /** 7 to 20 digits with the usual signs between them, and perhaps an extension: "+44 (0)1632 960-123 ext 12". */
    public static function isPhone(string $value): bool
    {
        $number = preg_replace('/\s*(ext\.?|extension|x)\s*\d{1,6}$/i', '', $value) ?? '';
        $digits = strlen(preg_replace('/\D/', '', $number) ?? '');

        return preg_match('/^\+?[\d\s().\-\/]+$/', $number) === 1 && $digits >= 7 && $digits <= 20;
    }

    /**
     * Fills {field}, {max} and {min} in one pass, so a label that holds "{max}" stays as it is. A message that was left
     * empty in the CMS still counts as a problem: the label of the field stands for it.
     *
     * @param  array<string, mixed>  $messages
     * @param  FormField  $field
     */
    public static function say(array $messages, string $name, array $field, int $max = 0): string
    {
        $words = trim(is_string($messages[$name] ?? null) ? $messages[$name] : '');

        return $words === '' ? $field['label'] : strtr($words, ['{field}' => $field['label'], '{max}' => (string) $max, '{min}' => '0']);
    }

    /**
     * @param  FormField  $field
     * @param  array<string, mixed>  $sent
     * @param  array<string, mixed>  $files
     * @return Answer
     */
    private static function read(array $field, array $sent, array $files): mixed
    {
        $value = $sent[$field['name']] ?? null;

        return match ($field['kind']) {
            'file' => ($files[$field['name']] ?? null) instanceof UploadedFile ? $files[$field['name']] : null,
            'tick' => is_string($value) && $value !== '',
            'choices' => ($field['several'] ?? false)
                ? array_values(array_unique(array_filter(
                    array_map(fn (mixed $one): string => is_string($one) ? self::oneLine($one) : '', is_array($value) ? $value : [$value]),
                    fn (string $one): bool => $one !== '',
                )))
                : (is_string($value) ? self::oneLine($value) : ''),
            'message' => is_string($value) ? self::severalLines($value) : '',
            default => is_string($value) ? self::oneLine($value) : '',
        };
    }

    /**
     * @param  FormField  $field
     * @param  array<string, Answer>  $answers
     * @param  array<string, mixed>  $messages
     */
    private static function problemWith(array $field, array $answers, array $messages): ?string
    {
        $answer = $answers[$field['name']] ?? null;
        $kind = $field['kind'];

        if ($answer === null || $answer === '' || $answer === [] || $answer === false) {
            $with = $field['requiredWith'] ?? null;
            if ($with !== null && str_contains(implode(' ', (array) ($answers[$with['field']] ?? '')), $with['word'])) {
                return self::say($messages, 'phoneForWhatsapp', $field);
            }
            if (! $field['required']) {
                return null;
            }

            return match ($kind) {
                'tick' => self::say($messages, 'consent', $field),
                'file' => self::say($messages, 'fileRequired', $field),
                'select' => self::say($messages, 'choose', $field),
                'choices' => self::say($messages, ($field['several'] ?? false) ? 'chooseSeveral' : 'choose', $field),
                default => self::say($messages, 'required', $field),
            };
        }

        if ($answer instanceof UploadedFile) {
            if (! $answer->isValid()) {
                // Larger than PHP takes, or not sent whole.
                return in_array($answer->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? self::say($messages, 'fileSize', $field, FormFile::MAX_MEGABYTES)
                    : self::say($messages, 'fileType', $field);
            }
            if ((int) $answer->getSize() > FormFile::MAX_BYTES) {
                return self::say($messages, 'fileSize', $field, FormFile::MAX_MEGABYTES);
            }

            return (int) $answer->getSize() > 0 && FormFile::endingOf($answer->getClientOriginalName()) !== null
                ? null
                : self::say($messages, 'fileType', $field);
        }

        if ($kind === 'tick') {
            return null;
        }

        if ($kind === 'select' || $kind === 'choices') {
            // A role that closed after the page was opened is still taken: App\Forms\TakeForm looks it up.
            if ($field['mayBeGone'] ?? false) {
                return null;
            }
            $known = array_column($field['options'] ?? [], 'value');
            foreach ((array) $answer as $one) {
                if (! in_array($one, $known, true)) {
                    return self::say($messages, 'choose', $field);
                }
            }

            return null;
        }

        $value = is_string($answer) ? $answer : '';
        $max = $field['max'] ?? 1000;
        if (mb_strlen($value) > $max) {
            return self::say($messages, 'tooLong', $field, $max);
        }
        if ($kind === 'line' && ($field['type'] ?? '') === 'email' && ! self::isEmail($value)) {
            return self::say($messages, 'email', $field);
        }
        if ($kind === 'line' && ($field['type'] ?? '') === 'tel' && ! self::isPhone($value)) {
            return self::say($messages, 'phone', $field);
        }

        return null;
    }
}
