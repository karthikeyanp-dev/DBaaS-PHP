<?php

// A role on the Careers page (docs/content-model.md, "vacancy"). Its key, status (draft, open or closed) and place in
// the list are columns beside these fields (App\Models\Vacancy). An open role disappears by itself at the end of its
// closing date, UK time.

use App\Cms\DocumentType;
use App\Cms\Field;

$points = fn (string $label, string $one) => Field::list($label)->one($one)->max(30)->item([
    'text' => Field::paragraph('Text')->max(400)->required(),
]);

return DocumentType::define('vacancy', 'Vacancy', hasAddress: false)
    ->fields([
        'title' => Field::text('Job title')->max(120)->required(),
        'department' => Field::choice([
            'engineering' => 'Engineering',
            'creative-marketing' => 'Creative and marketing',
            'operations' => 'Operations',
        ], 'Team')->default('engineering')->required(),
        'location' => Field::text('Place')->max(80)->help('Such as “Remote” or “Chennai, onsite”.'),
        'type' => Field::text('Kind of contract')->max(80)->help('Such as “Full-time”.'),
        'summary' => Field::paragraph('Summary')->max(1500),
        'responsibilities' => $points('Responsibilities', 'Responsibility'),
        'requirements' => $points('Requirements', 'Requirement'),
        'description' => Field::longText('Full description')->help('Only when the role needs more than the summary.'),
        'closingDate' => Field::date('Closing date')
            ->help('The last day on which somebody can apply. After it the role disappears from the website by itself.'),
    ]);
