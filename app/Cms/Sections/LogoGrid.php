<?php

// The logos of clients, and below them the partners as pills (docs/content-model.md, "logoGrid", with the renames at
// its top: both are chosen here). Clients need a picture; a partner without one shows its name. Template:
// resources/views/sections/logo-grid.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('logoGrid', 'Logos')
    ->help('The logos of clients, and below them the names of partners.')
    ->fields([
        'intro' => Field::heading(),
        'clients' => Field::references('logo', 'Clients')->only(['client'])->max(30),
        'partnersLabel' => Field::text('Words in front of the partners')->max(80),
        'partners' => Field::references('logo', 'Partners')->only(['partner'])->max(20),
    ])
    ->options([
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these logos', 'intro' => 'One or two sentences that introduce them.'],
        'partnersLabel' => 'Partners',
    ]);
