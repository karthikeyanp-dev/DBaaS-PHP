<?php

// Steps one after the other (docs/content-model.md, "processSteps", with the renames at its top: `numbered` with a side
// panel is the variant `panel`). The dark style always stands on the dark purple background; the others stand on white
// or the light tint. The small label is drawn by the time line only. Template:
// resources/views/sections/process-steps.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('processSteps', 'Steps')
    ->help('What happens one after the other: how you work, or how the company grew.')
    ->fields([
        'intro' => Field::heading(),
        'steps' => Field::list('Steps')->one('Step')->min(1)->max(12)->item([
            'label' => Field::text('Small label')->max(60)->help('For example a year. Shown in the time line only.'),
            'title' => Field::text('Title')->max(200)->required(),
            'text' => Field::paragraph('Text')->max(600),
        ]),
        'aside' => Field::group([
            'title' => Field::text('Title')->max(80),
            'items' => Field::list('Figures')->one('Figure')->max(6)->item([
                'label' => Field::text('What it is')->max(60)->required(),
                'value' => Field::text('Figure')->max(20)->required(),
            ]),
        ], 'Panel next to the steps')->when('variant', 'panel'),
    ])
    ->options([
        'variant' => Field::choice([
            'dark' => 'Dark purple, with a number',
            'timeline' => 'Time line',
            'numbered' => 'Numbers in circles',
            'panel' => 'Numbers in circles, with a panel',
        ], 'Style')->default('dark'),
        'stepLabel' => Field::text('Word in front of each number')->max(20)->default('Step')->when('variant', 'dark'),
        'background' => Field::lightBackground()->when('variant', ['timeline', 'numbered', 'panel']),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these steps', 'intro' => 'One or two sentences that introduce them.'],
        'steps' => [
            ['label' => 'At first', 'title' => 'First step', 'text' => 'One or two sentences about this step.'],
            ['label' => 'Then', 'title' => 'Second step', 'text' => 'One or two sentences about this step.'],
            ['label' => 'At last', 'title' => 'Third step', 'text' => 'One or two sentences about this step.'],
        ],
        'aside' => [
            'title' => 'A title for the panel',
            'items' => [
                ['label' => 'What the first figure is', 'value' => '1'],
                ['label' => 'What the second figure is', 'value' => '2'],
            ],
        ],
    ]);
