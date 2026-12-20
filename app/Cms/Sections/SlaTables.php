<?php

// Small tables and ticked lists next to each other (docs/content-model.md, "slaTables", with the renames at its top:
// `panels` became `tables` and `checklists`). Three columns at most, because a phone has no room for more; a column
// without a heading is left out. Template: resources/views/sections/sla-tables.blade.php.

use App\Cms\Field;
use App\Cms\Section;

$columns = fn () => [
    'first' => Field::text('Column 1')->max(120),
    'second' => Field::text('Column 2')->max(120),
    'third' => Field::text('Column 3')->max(120),
];

return Section::define('slaTables', 'Tables and checklists')
    ->help('Exact promises: small tables and ticked lists next to each other.')
    ->fields([
        'intro' => Field::heading(),
        'tables' => Field::list('Tables')->one('Table')->max(4)->item([
            'title' => Field::text('Title')->max(80)->required(),
            'headings' => Field::group($columns(), 'Headings of the columns'),
            'rows' => Field::list('Rows')->one('Row')->max(12)->item($columns()),
        ]),
        'checklists' => Field::list('Checklists')->one('Checklist')->max(4)->item([
            'title' => Field::text('Title')->max(80)->required(),
            'items' => Field::list('Points')->one('Point')->max(12)->item([
                'text' => Field::text('Text')->max(200)->required(),
            ]),
        ]),
    ])
    ->options([
        'background' => Field::lightBackground('tint'),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these promises', 'intro' => 'One or two sentences that introduce them.'],
        'tables' => [[
            'title' => 'A table',
            'headings' => ['first' => 'What', 'second' => 'When'],
            'rows' => [['first' => 'First row', 'second' => 'A time'], ['first' => 'Second row', 'second' => 'A time']],
        ]],
        'checklists' => [['title' => 'A checklist', 'items' => [['text' => 'First point'], ['text' => 'Second point']]]],
    ]);
