<?php

// The company details and what belongs to the whole website (docs/content-model.md, "site", with the shorter names of
// its renames): one record, shown on every page, changed in Settings (Phase 6). Who gets the forms by email is not here
// but in `recipients`, because everybody who opens the editor gets these details and only admins may see that.

use App\Cms\DocumentType;
use App\Cms\Field;

$cookieKind = fn (string $label, string $help) => Field::group([
    'name' => Field::text('Name')->max(60),
    'description' => Field::paragraph('What it is for')->max(300),
], $label)->help($help);

return DocumentType::define('site', 'Company details', hasAddress: false)
    ->fields([
        'companyName' => Field::text('Company name')->max(80)->required(),
        'legalName' => Field::text('Registered name')->max(80),
        'companyNumber' => Field::text('Company number')->max(20),
        'vatNumber' => Field::text('VAT number')->max(20),
        'address' => Field::group([
            'line1' => Field::text('Address, line 1')->max(80),
            'line2' => Field::text('Address, line 2')->max(80),
            'town' => Field::text('Town or city')->max(60),
            'postcode' => Field::text('Postcode')->max(12),
            'country' => Field::text('Country')->max(60),
        ], 'Registered office'),
        'logoOnLight' => Field::picture('Logo for light backgrounds'),
        'logoOnDark' => Field::picture('Logo for dark backgrounds'),
        'browserIcon' => Field::picture('Icon in the browser tab')->help('A square picture, at least 48 pixels wide.'),
        'footerText' => Field::paragraph('Text in the footer')->max(300),
        'phone' => Field::text('Phone number')->max(30)->help('As visitors read it, such as +44 1234 567890.'),
        'phoneLink' => Field::text('Phone number for dialling')->max(40)
            ->pattern('/^tel:\+?[0-9()\-.]{3,30}$/', 'Start with tel: and use no spaces, such as tel:+441234567890.'),
        'email' => Field::email('Email address'),
        'whatsapp' => Field::text('WhatsApp address')->max(200)
            ->pattern('#^https://[^\s<>"]+$#', 'Start with https://, such as https://wa.me/441234567890.'),
        'topBarNote' => Field::text('Note in the top bar')->max(80),
        'social' => Field::list('Social media')->one('Link')->max(8)->item([
            'network' => Field::choice(['linkedin' => 'LinkedIn', 'x' => 'X', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'], 'Network')->required(),
            'address' => Field::text('Address')->max(300)->required()
                ->pattern('#^https://[^\s<>"]+$#', 'Start with https://.'),
        ]),
        'seo' => Field::group([
            'titleEnding' => Field::text('Ending of every title')->max(60)->help('Such as “| DBaaS Ltd”.'),
            'description' => Field::paragraph('Description')->max(320)
                ->help('For pages without a description and without an introduction of their own.'),
            'image' => Field::picture('Picture for shared links'),
        ], 'Search engines, for pages without their own words'),
        'cookies' => Field::group([
            'heading' => Field::text('Heading')->max(80),
            'body' => Field::paragraph('Text')->max(600),
            'acceptLabel' => Field::text('Button: accept all')->max(40),
            'rejectLabel' => Field::text('Button: reject all')->max(40),
            'settingsLabel' => Field::text('Button: choose')->max(40),
            'policyLink' => Field::link('Link to the policy')->textOnly(),
            'footerLabel' => Field::text('Link in the footer')->max(40),
            'choicesHeading' => Field::text('Heading of the choices')->max(80),
            'choicesBody' => Field::paragraph('Text of the choices')->max(600),
            'saveLabel' => Field::text('Button: save')->max(40),
            'closeLabel' => Field::text('Button: close')->max(40),
            'alwaysOnLabel' => Field::text('Words next to the essential cookies')->max(40),
            'necessary' => $cookieKind('Essential cookies', 'Always on.'),
            'analytics' => $cookieKind('Statistics', 'Without a name this kind is not used.'),
            'functional' => $cookieKind('Extra features', 'Without a name this kind is not used.'),
        ], 'Cookie notice'),
        'notFound' => Field::group([
            'heading' => Field::text('Heading')->max(120),
            'text' => Field::paragraph('Text')->max(400),
            'buttons' => Field::buttons(),
        ], 'Page not found'),
    ]);
