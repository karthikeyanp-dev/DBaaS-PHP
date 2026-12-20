<?php

// A longer text with headings, lists and links (docs/content-model.md, "richText"). Template:
// resources/views/sections/rich-text.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('richText', 'Text')
    ->help('A longer text with headings, lists and links.')
    ->fields([
        'content' => Field::longText('Text')->required(),
    ])
    ->options([
        'width' => Field::choice(['narrow' => 'Narrow, easier to read', 'wide' => 'Wide'], 'Width')->default('narrow'),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'content' => [
            ['type' => 'heading', 'level' => 2, 'content' => [['text' => 'A heading']]],
            ['type' => 'paragraph', 'content' => [['text' => 'A few sentences.']]],
        ],
    ]);
