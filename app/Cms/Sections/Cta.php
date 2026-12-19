<?php

// A call to action (docs/content-model.md, "cta", with the renames at its top: the download and the flipbook are two
// ordinary buttons). `band` is the dark purple band at the end of most pages; `panel` is the company profile panel of
// mockup 02, with an upright cover. Template: resources/views/sections/cta.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('cta', 'Call to action')
    ->help('Asks visitors to do one thing, such as getting in touch or opening a brochure.')
    ->fields([
        'image' => Field::picture('Cover')->help('An upright picture.')->when('variant', 'panel'),
        'eyebrow' => Field::text('Small label')->max(60)->when('variant', 'panel'),
        'heading' => Field::text('Heading')->max(120)->required(),
        'text' => Field::paragraph('Text')->max(400),
        'buttons' => Field::buttons(),
    ])
    ->options([
        'variant' => Field::choice(['band' => 'Dark purple band', 'panel' => 'Light panel with a cover'], 'Style')->default('band'),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'heading' => 'A question or an invitation',
        'text' => 'One or two sentences that say what happens next.',
        'buttons' => [
            ['link' => ['to' => '#example', 'label' => 'First button', 'style' => 'primary', 'arrow' => true]],
        ],
    ]);
