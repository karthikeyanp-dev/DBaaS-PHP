<?php

// Service cards (docs/content-model.md, "serviceCards", with the renames at its top). Title, text, icon and logo come
// from each service (cardTitle or title, cardSummary, icon, logo), so editing a card edits the service. `related` is
// the small look of the related services at the end of a service page. An empty linkLabel draws no link. Template:
// resources/views/sections/service-cards.blade.php.

use App\Cms\Field;
use App\Cms\Section;

return Section::define('serviceCards', 'Service cards')
    ->help('The services you choose, each as a card that leads to its page.')
    ->fields([
        'intro' => Field::heading(),
        'services' => Field::references('service', 'Services')->max(24),
    ])
    ->options([
        'style' => Field::choice(['card' => 'With an icon', 'logo' => 'With a logo', 'related' => 'Small'], 'Card style')
            ->default('card'),
        'linkLabel' => Field::text('Words on each card that lead to the page')->max(40)->default('Read more')
            ->help('Empty: only the title is a link.')->when('style', ['card', 'logo']),
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'intro' => ['eyebrow' => 'A small label', 'heading' => 'A heading for these services', 'intro' => 'One or two sentences that introduce them.'],
    ]);
