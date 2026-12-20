<?php

// A picture on one side and a text on the other (docs/content-model.md, "imageText"). Not used by the prepared content,
// but part of the gallery. Template: resources/views/sections/image-text.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('imageText', 'Picture and text')
    ->help('A picture on one side and a text on the other.')
    ->fields([
        'intro' => Field::heading(),
        'image' => Field::picture('Picture'),
        'body' => Field::longText('Text'),
        'buttons' => Field::buttons(),
    ])
    ->options([
        'imagePosition' => Field::choice(['right' => 'On the right', 'left' => 'On the left'], 'Picture')->default('right'),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for this text', 'intro' => 'One or two sentences that introduce it.'],
        'body' => [['type' => 'paragraph', 'content' => [['text' => 'A few sentences about the picture.']]]],
        'buttons' => [['link' => ['to' => '#example', 'label' => 'A button', 'style' => 'primary', 'arrow' => true]]],
    ]);
