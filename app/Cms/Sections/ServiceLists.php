<?php

// One or two lists of services as small tiles with their names (docs/content-model.md, "serviceLists"). A list without
// a live service is left out. Template: resources/views/sections/service-lists.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('serviceLists', 'Lists of services')
    ->help('One or two groups of services as small tiles with their names.')
    ->fields([
        'intro' => Field::heading(),
        'lists' => Field::list('Lists')->one('List')->min(1)->max(2)->item([
            'title' => Field::text('Title')->max(80)->required(),
            'description' => Field::paragraph('Text')->max(300),
            'link' => Field::link('Link')->textOnly(),
            'services' => Field::references('service', 'Services')->max(24),
        ]),
    ])
    ->options([
        'background' => Field::lightBackground('tint'),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these lists', 'intro' => 'One or two sentences that introduce them.'],
        'lists' => [
            ['title' => 'First list', 'description' => 'One sentence about these services.', 'link' => ['to' => '#example', 'label' => 'See all', 'arrow' => true]],
            ['title' => 'Second list', 'description' => 'One sentence about these services.'],
        ],
    ]);
