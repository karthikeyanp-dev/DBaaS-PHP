<?php

// A row of certificate badges (docs/content-model.md, "badgeStrip", with the renames at its top: the certificates are
// chosen here, in order). Nothing is drawn when none of them is live. Template:
// resources/views/sections/badge-strip.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('badgeStrip', 'Row of badges')
    ->help('The badges of your certificates in one row, with a link to all of them.')
    ->fields([
        'heading' => Field::text('Heading')->max(120),
        'link' => Field::link('Link')->textOnly(),
        'certificates' => Field::references('certificate', 'Certificates')->max(12),
    ])
    ->options([
        'background' => Field::lightBackground('tint'),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'heading' => 'A heading for the badges',
        'link' => ['to' => '#example', 'label' => 'See all', 'arrow' => true],
    ]);
