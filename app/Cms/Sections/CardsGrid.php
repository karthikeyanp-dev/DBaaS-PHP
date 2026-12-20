<?php

// Cards in a grid (docs/content-model.md, "cardsGrid"). The number in the numbered style comes from the order; the
// icon is optional in every style. Template: resources/views/sections/cards-grid.blade.php (Phase 2).

use App\Cms\Field;
use App\Cms\Section;

return Section::define('cardsGrid', 'Cards')
    ->fields([
        'intro' => Field::heading(),
        'cards' => Field::list('Cards')->one('Card')->min(1)->max(12)->item([
            'icon' => Field::icon(),
            'title' => Field::text('Title')->max(120)->required(),
            'text' => Field::paragraph('Text')->max(600),
            'link' => Field::link('Link')->textOnly(),
        ]),
    ])
    ->options([
        'variant' => Field::choice([
            'icon' => 'Icon cards (boxed)',
            'numbered' => 'Numbered cards (01, 02 …)',
            'plain' => 'Plain cards (no box)',
            'dark' => 'Dark cards',
            'horizontal' => 'Horizontal icon cards',
        ], 'Card style')->default('icon'),
        'columns' => Field::choice(['2' => 'Two in a row', '3' => 'Three in a row', '4' => 'Four in a row'], 'Columns')->default('3'),
        'splitHeading' => Field::toggle('Heading on the left, cards on the right')->default(false),
        'background' => Field::background('white'),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['heading' => 'A heading for these cards', 'intro' => 'One or two sentences that introduce the cards.'],
        'cards' => [
            ['icon' => 'shield-check', 'title' => 'A short title', 'text' => 'One or two sentences about this point.'],
            ['icon' => 'clock', 'title' => 'A short title', 'text' => 'One or two sentences about this point.'],
            ['icon' => 'users', 'title' => 'A short title', 'text' => 'One or two sentences about this point.'],
        ],
    ]);
