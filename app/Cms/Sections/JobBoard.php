<?php

// The open jobs (docs/content-model.md, "jobBoard"). The jobs are the open vacancies, in their own order; a vacancy
// closes at the end of its closing day in London. "Apply now" jumps to the CV form with the anchor in applyAnchor and
// chooses the job there. A page with a job board is never kept in the page cache. Template:
// resources/views/sections/job-board.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('jobBoard', 'Open jobs')
    ->help('All open vacancies, which visitors can filter by team and open to read more.')
    ->once()
    ->fields([
        'intro' => Field::heading(),
    ])
    ->options([
        'allRolesLabel' => Field::text('Button that shows every team')->max(40)->default('All roles')->required(),
        'applyAnchor' => Field::anchor()->default('apply')
            ->help('The "Anchor" of the CV form on this page. Empty: the jobs have no "Apply now" button.'),
        'emptyText' => Field::paragraph('Text when there are no open jobs')->max(400),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for the open jobs', 'intro' => 'One or two sentences that introduce them.'],
        'emptyText' => 'What visitors read when there are no open jobs.',
    ]);
