<?php

// One of the four forms (docs/content-model.md, "form", with the renames at its top: `aside` became `beside` and the
// fields next to it). The fields of each form are fixed (docs/site-behaviour.md, "Forms"); Phase 3 draws them, Phase 4
// sends them. Emails go to the addresses in "Who gets the forms", never to one from the request. Template:
// resources/views/sections/form.blade.php.

use App\Cms\Field;
use App\Cms\Section;

$forms = fn (string ...$types) => ['formType', array_values($types)];
$withSteps = fn (Field $field) => $field->when(...$forms('contact', 'quote'))->when('beside', true);

return Section::define('form', 'Form')
    ->help('One of the four forms: contact, quote, CV or a copy of a certificate.')
    ->once()
    ->fields([
        'eyebrow' => Field::text('Small label')->max(60),
        'title' => Field::text('Heading')->max(120)->required(),
        'intro' => Field::paragraph('Introduction')->max(400),
        'note' => Field::text('Note with a clock')->max(120)->when(...$forms('certificate-request', 'cv')),
        'consentLabel' => Field::paragraph('Words next to the tick box')->max(400)
            ->help('The links to the policies follow by themselves. Empty: the words all forms share.')
            ->when(...$forms('contact', 'quote', 'certificate-request')),
        'submitLabel' => Field::text('Words on the button')->max(40)->default('Send')->required(),
        'stepsTitle' => $withSteps(Field::text('Heading of the steps')->max(80)),
        'steps' => $withSteps(Field::list('Steps')->one('Step')->max(6)->item([
            'title' => Field::text('Title')->max(80)->required(),
            'text' => Field::paragraph('Text')->max(300),
        ])),
        'detailsTitle' => $withSteps(Field::text('Heading of the company details')->max(80)
            ->help('Empty: the details are left out.')),
        'map' => $withSteps(Field::picture('Picture of the office or a map')),
    ])
    ->options([
        'formType' => Field::choice([
            'contact' => 'Contact',
            'quote' => 'Quote',
            'cv' => 'CV',
            'certificate-request' => 'Copy of a certificate',
        ], 'Which form')->default('contact'),
        'beside' => Field::toggle('Show steps and company details beside the form')->default(false)
            ->when(...$forms('contact', 'quote')),
        'successMessage' => Field::paragraph('Message after sending')->max(400)->help('Empty: the words all forms share.'),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'eyebrow' => 'A small label',
        'title' => 'A heading for this form',
        'intro' => 'One or two sentences that say what it is for.',
        'note' => 'How soon there is an answer',
        'consentLabel' => 'What visitors agree to, in line with the',
        'stepsTitle' => 'What happens next',
        'steps' => [
            ['title' => 'First step', 'text' => 'One short sentence.'],
            ['title' => 'Second step', 'text' => 'One short sentence.'],
        ],
        'detailsTitle' => 'Company details',
        'beside' => true,
    ]);
