<?php

// A service (docs/content-model.md, "service", with the renames at its top): a page of its own, made like any page of
// its top and its sections, which also gives the cards, tiles and links that show it elsewhere. `category` of the
// prepared content is `parent`, the page above it (IT services or Website services), which makes the breadcrumb;
// "Related services" are a service cards section in the style `related`, with their own choice of services.

use App\Cms\DocumentType;
use App\Cms\Field;
use App\Cms\Hero;

return DocumentType::define('service', 'Service')
    ->fields([
        'title' => Field::text('Name of the service')->max(120)->required()
            ->help('Shown on its tiles and in the breadcrumb, and in search results without a title of its own.'),
        'parent' => Field::reference('page', 'Page above this one')->help('For the breadcrumb, such as IT services.'),
        'cardTitle' => Field::text('Title on its cards')->max(120)->help('Empty: the name of the service.'),
        'cardSummary' => Field::paragraph('Summary on its cards')->max(400)->help('One or two sentences.'),
        'icon' => Field::icon(),
        'logo' => Field::picture('Logo')->help('For the cards with a logo, such as those of the cloud platforms.'),
        'hero' => Field::section(Hero::section()),
        'sections' => Field::sections(),
        'seo' => Field::seo(),
    ]);
