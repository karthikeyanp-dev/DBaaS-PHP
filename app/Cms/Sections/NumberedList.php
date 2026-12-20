<?php

// Points under each other with a large number, next to the heading (docs/content-model.md, "numberedList"). Template:
// resources/views/sections/numbered-list.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('numberedList', 'Numbered list')
    ->help('Points under each other with a large number, next to the heading.')
    ->fields([
        'intro' => Field::heading(),
        'items' => Field::list('Points')->one('Point')->min(1)->max(16)->item([
            'title' => Field::text('Title')->max(120)->required(),
            'text' => Field::paragraph('Text')->max(800),
        ]),
    ])
    ->options([
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these points', 'intro' => 'One or two sentences that introduce them.'],
        'items' => [
            ['title' => 'First point', 'text' => 'One or two sentences about this point.'],
            ['title' => 'Second point', 'text' => 'One or two sentences about this point.'],
        ],
    ]);
