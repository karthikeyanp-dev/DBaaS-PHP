<?php

namespace App\Cms;

/**
 * The fields of the four forms, in their order (docs/site-behaviour.md, "Forms"), described once: Phase 3 draws them
 * from this, Phase 4 checks what is sent against the same description. Labels and choices come from the words of the
 * website; a field without a label, or a choice without options, is left out, and so is what is sent for it.
 *
 * A field: kind (line, select, message, file, choices, tick), name, label, required, and by kind: type and autocomplete
 * of a line, max, first (the first line of a drop-down), options (value and label), several and look of choices
 * (grid, row or pills), hint, marked (a file that says it may be left empty), means of a tick box (consent or
 * accuracy), half (may stand next to another field), requiredWith (needed when another field's answer holds a word,
 * such as the phone for "WhatsApp") and mayBeGone (a role that may have closed since the page was drawn).
 *
 * @phpstan-type Option array{value: string, label: string}
 * @phpstan-type FormField array{kind: string, name: string, label: string, required: bool, type?: string, autocomplete?: string, max?: int, first?: string, options?: list<Option>, several?: bool, look?: string, hint?: string, marked?: bool, means?: string, half?: bool, requiredWith?: array{field: string, word: string}, mayBeGone?: bool}
 */
final class FormFields
{
    public const array TYPES = ['contact', 'quote', 'certificate-request', 'cv'];

    /**
     * @param  array<string, mixed>  $wording  the words of the website, as PageData gives them
     * @param  list<array{title: string}>  $services  the published services, in their order
     * @param  list<array{title: string, subtitle?: string|null, kind?: string|null}>  $certificates  the live certificates
     * @param  list<array{key: string, title: string}>  $vacancies  the open vacancies
     * @param  bool  $taking  for checking what was sent: a field whose choices may have gone since the page was drawn,
     *                        the role, stays even when none is left, so that a role that closed is still taken
     * @return list<FormField>
     */
    public static function of(string $type, string $consentLabel, array $wording, array $services, array $certificates, array $vacancies, bool $taking = false): array
    {
        $forms = self::group($wording, 'forms');
        $fields = match ($type) {
            'cv' => self::cv($forms, $vacancies),
            'certificate-request' => self::certificate($forms, $certificates),
            default => self::enquiry($type === 'quote', $forms, self::group($wording, 'serviceCategories'), $services),
        };
        $words = self::tickWords($type, $consentLabel, $wording);
        if ($words !== '') {
            $fields[] = ['kind' => 'tick', 'name' => $type === 'certificate-request' ? 'confirmation' : 'consent', 'label' => $words,
                'required' => true, 'means' => $type === 'certificate-request' ? 'accuracy' : 'consent'];
        }

        return array_values(array_filter($fields, fn (array $field): bool => trim($field['label']) !== ''
            && (! in_array($field['kind'], ['select', 'choices'], true) || ($field['options'] ?? []) !== [] || ($taking && ($field['mayBeGone'] ?? false)))));
    }

    /**
     * The words next to the tick box: those of the section, or else those the contact and quote forms share. The CV
     * form has none. Empty: there is no tick box.
     *
     * @param  array<string, mixed>  $wording
     */
    public static function tickWords(string $type, string $own, array $wording): string
    {
        if ($type === 'cv') {
            return '';
        }

        return trim($own) !== '' || $type === 'certificate-request'
            ? trim($own)
            : trim(self::text(self::group(self::group($wording, 'forms'), 'consentLinks'), 'consentIntro'));
    }

    /**
     * A certificate as the form names it, such as "ISO 9001 quality management". Only a capital that starts an
     * ordinary word is lowered, so "IT service management" stays as it is.
     */
    public static function certificateName(string $title, ?string $subtitle): string
    {
        $words = trim((string) $subtitle);
        if (preg_match('/^[A-Z][a-z]/', $words) === 1) {
            $words = lcfirst($words);
        }

        return $words === '' ? $title : "{$title} {$words}";
    }

    /**
     * @param  array<string, mixed>  $forms
     * @param  array<string, mixed>  $areas
     * @param  list<array{title: string}>  $services
     * @return list<FormField>
     */
    private static function enquiry(bool $quote, array $forms, array $areas, array $services): array
    {
        $labels = self::group($forms, 'contact');
        $first = self::text($forms, 'selectPlaceholder');
        $other = trim(self::text($forms, 'otherOption'));

        return [
            self::line('firstName', self::text($labels, 'firstName'), 80, 'given-name', true),
            self::line('lastName', self::text($labels, 'lastName'), 80, 'family-name', false),
            self::line('email', self::text($labels, 'email'), 254, 'email', true, 'email'),
            self::line('phone', self::text($labels, 'phone'), 30, 'tel', $quote, 'tel'),
            self::line('company', self::text($labels, 'company'), 150, 'organization', $quote),
            ['kind' => 'select', 'name' => 'country', 'label' => self::text($labels, 'country'), 'required' => $quote, 'half' => true,
                'first' => $first, 'autocomplete' => 'country-name', 'options' => self::options($labels, 'countryOptions')],
            ['kind' => 'select', 'name' => 'serviceArea', 'label' => self::text($labels, 'serviceArea'), 'required' => true, 'half' => true,
                'first' => $first, 'options' => array_values(array_map(self::option(...), array_filter(
                    array_map(fn (mixed $label): string => is_string($label) ? trim($label) : '', $areas),
                    fn (string $label): bool => $label !== '',
                )))],
            ['kind' => 'select', 'name' => 'service', 'label' => self::text($labels, 'specificService'), 'required' => $quote, 'half' => true,
                'first' => $first, 'options' => [
                    ...array_map(fn (array $service): array => self::option($service['title']), $services),
                    ...($other !== '' ? [self::option($other)] : []),
                ]],
            ['kind' => 'message', 'name' => 'message', 'label' => self::text($labels, 'message'), 'required' => true, 'max' => 1000,
                'hint' => self::text($labels, 'messageHint')],
            ['kind' => 'file', 'name' => 'attachment', 'label' => self::text($labels, 'attachment'), 'required' => false,
                'hint' => self::text($forms, 'fileHint'), 'marked' => true],
        ];
    }

    /**
     * @param  array<string, mixed>  $forms
     * @param  list<array{title: string, subtitle?: string|null, kind?: string|null}>  $certificates
     * @return list<FormField>
     */
    private static function certificate(array $forms, array $certificates): array
    {
        $labels = self::group($forms, 'certificateRequest');
        $first = self::text($forms, 'selectPlaceholder');
        // Commitments, such as an employer scheme, have no document to send.
        $documents = array_filter($certificates, fn (array $certificate): bool => in_array($certificate['kind'] ?? null, ['iso', 'security'], true));

        return [
            self::line('fullName', self::text($labels, 'fullName'), 120, 'name', true),
            self::line('email', self::text($labels, 'workEmail'), 254, 'email', true, 'email'),
            // Needed only to answer by WhatsApp (docs/site-behaviour.md, "Fields").
            [...self::line('phone', self::text($labels, 'phone'), 30, 'tel', false, 'tel'), 'requiredWith' => ['field' => 'delivery', 'word' => 'WhatsApp']],
            self::line('organisation', self::text($labels, 'organisation'), 150, 'organization', true),
            ['kind' => 'select', 'name' => 'industry', 'label' => self::text($labels, 'industry'), 'required' => true, 'half' => true,
                'first' => $first, 'options' => self::options($labels, 'industryOptions')],
            ['kind' => 'select', 'name' => 'isoStatus', 'label' => self::text($labels, 'isoStatus'), 'required' => false, 'half' => true,
                'first' => $first, 'options' => self::options($labels, 'isoStatusOptions')],
            ['kind' => 'choices', 'name' => 'certificates', 'label' => self::text($labels, 'certificates'), 'required' => true,
                'several' => true, 'look' => 'grid', 'options' => array_values(array_map(
                    fn (array $certificate): array => self::option(self::certificateName($certificate['title'], $certificate['subtitle'] ?? null)),
                    $documents,
                ))],
            ['kind' => 'choices', 'name' => 'delivery', 'label' => self::text($labels, 'delivery'), 'required' => false,
                'several' => false, 'look' => 'row', 'options' => self::options($labels, 'deliveryOptions')],
        ];
    }

    /**
     * @param  array<string, mixed>  $forms
     * @param  list<array{key: string, title: string}>  $vacancies
     * @return list<FormField>
     */
    private static function cv(array $forms, array $vacancies): array
    {
        $labels = self::group($forms, 'cv');

        return [
            self::line('fullName', self::text($labels, 'fullName'), 120, 'name', true),
            self::line('email', self::text($labels, 'email'), 254, 'email', true, 'email'),
            ['kind' => 'select', 'name' => 'role', 'label' => self::text($labels, 'role'), 'required' => false,
                'first' => self::text($labels, 'roleAny'), 'mayBeGone' => true,
                'options' => array_map(fn (array $vacancy): array => ['value' => $vacancy['key'], 'label' => $vacancy['title']], $vacancies)],
            ['kind' => 'choices', 'name' => 'expertise', 'label' => self::text($labels, 'expertise'), 'required' => false,
                'several' => true, 'look' => 'pills', 'options' => self::options($labels, 'expertiseOptions')],
            ['kind' => 'file', 'name' => 'cv', 'label' => self::text($labels, 'cv'), 'required' => true, 'hint' => self::text($forms, 'fileHint')],
        ];
    }

    /** @return FormField */
    private static function line(string $name, string $label, int $max, string $autocomplete, bool $required, string $type = 'text'): array
    {
        return ['kind' => 'line', 'type' => $type, 'name' => $name, 'label' => $label, 'required' => $required, 'max' => $max,
            'autocomplete' => $autocomplete, 'half' => true];
    }

    /** @return Option */
    private static function option(string $label): array
    {
        return ['value' => $label, 'label' => $label];
    }

    /**
     * The choices of an options list of the wording (App\Cms\Field::options()), without the empty ones.
     *
     * @param  array<string, mixed>  $group
     * @return list<Option>
     */
    private static function options(array $group, string $name): array
    {
        $options = [];
        foreach (is_array($group[$name] ?? null) ? $group[$name] : [] as $item) {
            $label = is_array($item) && is_string($item['label'] ?? null) ? trim($item['label']) : '';
            if ($label !== '') {
                $options[] = self::option($label);
            }
        }

        return $options;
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
