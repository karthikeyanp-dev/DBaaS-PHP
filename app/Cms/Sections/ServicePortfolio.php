<?php

// Two large panels of services (docs/content-model.md, "servicePortfolio"). A point linked to a live service makes
// the whole row a link; if that service is not live, the point stays without one. Template:
// resources/views/sections/service-portfolio.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('servicePortfolio', 'Two large panels')
    ->help('Two groups of services next to each other, each with a short list.')
    ->fields([
        'intro' => Field::heading(),
        'engines' => Field::list('Panels')->one('Panel')->min(1)->max(2)->item([
            'icon' => Field::icon(),
            'eyebrow' => Field::text('Small label')->max(60),
            'title' => Field::text('Title')->max(120)->required(),
            'text' => Field::paragraph('Text')->max(400),
            'items' => Field::list('Points')->one('Point')->max(8)->item([
                'icon' => Field::icon(),
                'title' => Field::text('Title')->max(120)->required(),
                'text' => Field::paragraph('Text')->max(300),
                'service' => Field::reference('service', 'Service behind this point')
                    ->help('The whole row then leads to the page of the service.'),
            ]),
            'link' => Field::link('Link')->textOnly(),
        ]),
    ])
    ->options([
        'background' => Field::lightBackground('tint'),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these panels', 'intro' => 'One or two sentences that introduce them.'],
        'engines' => [
            [
                'icon' => 'layers',
                'eyebrow' => 'First group',
                'title' => 'What the first group does',
                'text' => 'One or two sentences about it.',
                'items' => [
                    ['icon' => 'target', 'title' => 'First point', 'text' => 'One short sentence.'],
                    ['icon' => 'clock', 'title' => 'Second point', 'text' => 'One short sentence.'],
                ],
                'link' => ['to' => '#example', 'label' => 'See all', 'arrow' => true],
            ],
            [
                'icon' => 'cloud',
                'eyebrow' => 'Second group',
                'title' => 'What the second group does',
                'text' => 'One or two sentences about it.',
                'items' => [['icon' => 'lock', 'title' => 'First point', 'text' => 'One short sentence.']],
            ],
        ],
    ]);
