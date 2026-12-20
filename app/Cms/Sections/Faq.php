<?php

// Questions that open to show their answer (docs/content-model.md, "faq", with the renames at its top: `defaultOpen`
// became `firstOpen`). Template: resources/views/sections/faq.blade.php.

use App\Cms\Field;
use App\Cms\Section;

$answer = fn (string $text) => [['type' => 'paragraph', 'content' => [['text' => $text]]]];

return Section::define('faq', 'Questions and answers')
    ->help('Questions that visitors can open to read the answer.')
    ->fields([
        'intro' => Field::heading(),
        'items' => Field::list('Questions')->one('Question')->min(1)->max(30)->item([
            'question' => Field::text('Question')->max(200)->required(),
            'answer' => Field::longText('Answer')->required(),
        ]),
    ])
    ->options([
        'firstOpen' => Field::toggle('The first answer is open from the start')->default(true),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these questions', 'intro' => 'One or two sentences that introduce them.'],
        'items' => [
            ['question' => 'A first question?', 'answer' => $answer('The answer in a few sentences.')],
            ['question' => 'A second question?', 'answer' => $answer('The answer in a few sentences.')],
        ],
    ]);
