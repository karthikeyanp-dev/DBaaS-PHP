<?php

// Certificate cards (docs/content-model.md, "certificationGrid", with the renames at its top). The link on each card
// jumps to the form with the anchor in requestAnchor and chooses the certificate there; without both there is no link.
// Template: resources/views/sections/certification-grid.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('certificationGrid', 'Certificates')
    ->help('The certificates you choose, each as a card with its badge and a short text.')
    ->fields([
        'intro' => Field::heading(),
        'certificates' => Field::references('certificate', 'Certificates')->max(24),
    ])
    ->options([
        'requestLabel' => Field::text('Link on each card')->max(40)->default('Request a copy')
            ->help('Empty: the cards have no link.'),
        'requestAnchor' => Field::anchor()->default('request')->help('The "Anchor" of a form on this page.'),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these certificates', 'intro' => 'One or two sentences that introduce them.'],
    ]);
