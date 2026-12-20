<?php

// Key figures (docs/content-model.md, "statsCard"). The white card stands half over the bottom of a dark top of the
// page, so it only fits as the first section. Template: resources/views/sections/stats-card.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('statsCard', 'Key figures')
    ->help('A white card with two to four figures. It stands half over the dark top of a page.')
    ->fields([
        'stats' => Field::list('Figures')->one('Figure')->min(2)->max(4)->item([
            'icon' => Field::icon()->required(),
            'value' => Field::text('Figure')->max(20)->required(),
            'label' => Field::text('What it is')->max(60)->required(),
        ]),
    ])
    ->options([
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'stats' => [
            ['icon' => 'gauge', 'value' => '1', 'label' => 'What the first figure is'],
            ['icon' => 'clock', 'value' => '2', 'label' => 'What the second figure is'],
            ['icon' => 'users', 'value' => '3', 'label' => 'What the third figure is'],
        ],
    ]);
