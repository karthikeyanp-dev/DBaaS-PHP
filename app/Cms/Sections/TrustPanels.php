<?php

// Panels with logos, badges or a ticked list (docs/content-model.md, "trustPanels", with the renames at its top: the
// colours follow from the order, so two panels side by side always go together). Logos and badges without a picture
// are left out. Template: resources/views/sections/trust-panels.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('trustPanels', 'Frameworks and partners')
    ->help('Panels with logos, badges or a ticked list, for example of suppliers.')
    ->fields([
        'panels' => Field::list('Panels')->one('Panel')->min(1)->max(3)->item([
            'title' => Field::text('Title')->max(120)->required(),
            'intro' => Field::paragraph('Text')->max(400),
            'logos' => Field::references('logo', 'Logos')->max(8),
            'certificates' => Field::references('certificate', 'Certificates')->max(8),
            'items' => Field::list('Ticked list')->one('Point')->max(12)->item([
                'text' => Field::text('Text')->max(120)->required(),
            ]),
        ]),
    ])
    ->options([
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'panels' => [
            ['title' => 'A title for the first panel', 'intro' => 'One or two sentences about it.', 'items' => [['text' => 'First point'], ['text' => 'Second point']]],
            ['title' => 'A title for the second panel', 'intro' => 'One or two sentences about it.', 'items' => [['text' => 'First point'], ['text' => 'Second point']]],
        ],
    ]);
