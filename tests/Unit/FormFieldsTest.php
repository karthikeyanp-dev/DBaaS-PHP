<?php

use App\Cms\FormFields;

// The fields of the four forms (docs/site-behaviour.md, "Forms"), described once for drawing and, in Phase 4, checking.

function formWording(array $changes = []): array
{
    $wording = [
        'forms' => [
            'selectPlaceholder' => 'Select…',
            'otherOption' => 'Other',
            'fileHint' => 'PDF, DOC or DOCX, up to 5 MB',
            'consentLinks' => ['consentIntro' => 'I agree to be contacted, in line with the'],
            'contact' => [
                'firstName' => 'First name', 'lastName' => 'Last name', 'email' => 'Email', 'phone' => 'Phone',
                'company' => 'Company', 'country' => 'Country', 'countryOptions' => [['label' => 'United Kingdom'], ['label' => ' ']],
                'serviceArea' => 'Service', 'specificService' => 'Specific service', 'message' => 'Tell us about your project',
                'messageHint' => 'Up to 1,000 characters', 'attachment' => 'Attach a brief',
            ],
            'certificateRequest' => [
                'fullName' => 'Full name', 'workEmail' => 'Work email', 'phone' => 'Phone', 'organisation' => 'Organisation',
                'industry' => 'Industry', 'industryOptions' => [['label' => 'Public sector']],
                'isoStatus' => 'Your ISO 27001 status', 'isoStatusOptions' => [['label' => 'Certified']],
                'certificates' => 'Certificates needed', 'delivery' => 'Send it by',
                'deliveryOptions' => [['label' => 'Email'], ['label' => 'WhatsApp']],
            ],
            'cv' => [
                'fullName' => 'Full name', 'email' => 'Email', 'role' => 'Role', 'roleAny' => 'No specific role',
                'expertise' => 'Your field of expertise', 'expertiseOptions' => [['label' => 'Cloud architecture']], 'cv' => 'CV',
            ],
        ],
        'serviceCategories' => ['it' => 'IT services', 'web' => 'Web & app services'],
    ];

    return array_replace_recursive($wording, $changes);
}

function fieldNamed(array $fields, string $name): ?array
{
    return array_values(array_filter($fields, fn (array $field): bool => $field['name'] === $name))[0] ?? null;
}

it('describes the contact form, and asks more of the quote form', function () {
    $services = [['title' => 'Cloud computing'], ['title' => 'Web development']];
    $contact = FormFields::of('contact', '', formWording(), $services, [], []);
    $quote = FormFields::of('quote', '', formWording(), $services, [], []);

    expect(array_column($contact, 'name'))->toBe([
        'firstName', 'lastName', 'email', 'phone', 'company', 'country', 'serviceArea', 'service', 'message', 'attachment', 'consent',
    ])
        ->and(array_column(array_filter($contact, fn (array $field): bool => $field['required']), 'name'))
        ->toBe(['firstName', 'email', 'serviceArea', 'message', 'consent'])
        ->and(array_column(array_filter($quote, fn (array $field): bool => $field['required']), 'name'))
        ->toBe(['firstName', 'email', 'phone', 'company', 'country', 'serviceArea', 'service', 'message', 'consent'])
        ->and(fieldNamed($contact, 'country')['options'])->toBe([['value' => 'United Kingdom', 'label' => 'United Kingdom']])
        ->and(array_column(fieldNamed($contact, 'serviceArea')['options'], 'label'))->toBe(['IT services', 'Web & app services'])
        ->and(array_column(fieldNamed($contact, 'service')['options'], 'label'))->toBe(['Cloud computing', 'Web development', 'Other'])
        ->and(fieldNamed($contact, 'attachment')['marked'])->toBeTrue()
        ->and(fieldNamed($contact, 'consent')['label'])->toBe('I agree to be contacted, in line with the');
});

it('takes the words next to the tick box from the section first', function () {
    $own = FormFields::of('quote', 'I consent, in line with the', formWording(), [], [], []);
    $certificate = FormFields::of('certificate-request', '', formWording(), [], [], []);
    $cv = FormFields::of('cv', 'Never shown', formWording(), [], [], []);

    expect(fieldNamed($own, 'consent')['label'])->toBe('I consent, in line with the')
        // The certificate form has no shared words to fall back on: without its own there is no tick box.
        ->and(fieldNamed($certificate, 'confirmation'))->toBeNull()
        ->and(fieldNamed($cv, 'consent'))->toBeNull();
});

it('names the certificates on the request form, leaving out commitments', function () {
    $certificates = [
        ['title' => 'ISO 9001', 'subtitle' => 'Quality management', 'kind' => 'iso'],
        ['title' => 'ISO 20000-1', 'subtitle' => 'IT service management', 'kind' => 'iso'],
        ['title' => 'Cyber Essentials Plus', 'subtitle' => null, 'kind' => 'security'],
        ['title' => 'Living Wage employer', 'subtitle' => 'Fair pay', 'kind' => 'commitment'],
    ];
    $fields = FormFields::of('certificate-request', 'The details are accurate.', formWording(), [], $certificates, []);

    expect(array_column(fieldNamed($fields, 'certificates')['options'], 'label'))
        ->toBe(['ISO 9001 quality management', 'ISO 20000-1 IT service management', 'Cyber Essentials Plus'])
        ->and(fieldNamed($fields, 'confirmation'))->toMatchArray(['kind' => 'tick', 'required' => true, 'means' => 'accuracy'])
        ->and(fieldNamed($fields, 'email')['label'])->toBe('Work email')
        ->and(fieldNamed($fields, 'delivery'))->toMatchArray(['several' => false, 'look' => 'row']);
});

it('offers the open roles on the CV form, by their key, after "no specific role"', function () {
    $fields = FormFields::of('cv', '', formWording(), [], [], [['key' => 'bid-writer', 'title' => 'Bid Writer']]);

    expect(array_column($fields, 'name'))->toBe(['fullName', 'email', 'role', 'expertise', 'cv'])
        ->and(fieldNamed($fields, 'role'))->toMatchArray([
            'first' => 'No specific role',
            'options' => [['value' => 'bid-writer', 'label' => 'Bid Writer']],
            'required' => false,
        ])
        ->and(fieldNamed($fields, 'cv')['required'])->toBeTrue();
});

it('leaves out a field without a label and a choice without options', function () {
    $wording = formWording(['forms' => ['contact' => ['lastName' => ' ', 'countryOptions' => [['label' => ' ']]]]]);
    $fields = FormFields::of('contact', '', $wording, [], [], []);
    $cv = FormFields::of('cv', '', formWording(), [], [], []);

    expect(fieldNamed($fields, 'lastName'))->toBeNull()
        ->and(fieldNamed($fields, 'country'))->toBeNull()
        // "Other" is still a choice when no service is published.
        ->and(array_column(fieldNamed($fields, 'service')['options'], 'label'))->toBe(['Other'])
        ->and(fieldNamed($cv, 'role'))->toBeNull()
        // To check a form, the role stays: one that closed since the page was drawn is still taken.
        ->and(fieldNamed(FormFields::of('cv', '', formWording(), [], [], [], taking: true), 'role'))->toMatchArray(['options' => [], 'mayBeGone' => true]);
});
