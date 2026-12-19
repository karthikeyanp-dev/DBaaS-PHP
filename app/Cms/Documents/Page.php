<?php

// A page of the website (docs/content-model.md, "page"): its top (the hero), its sections and what search engines and
// shared links show. The page whose address is "home" is the home page, drawn at "/". The address and whether it is live
// are columns of the document, not fields (app/Cms/DocumentType.php). `template` of the prepared content is gone: a page
// is its hero and its sections.

use App\Cms\DocumentType;
use App\Cms\Field;
use App\Cms\Hero;

return DocumentType::define('page', 'Page')
    ->fields([
        'title' => Field::text('Name of the page')->max(120)->required()
            ->help('Shown in lists, in the breadcrumb and, without a title of its own, in search results.'),
        'parent' => Field::reference('page', 'Page above this one')->help('For the breadcrumb.'),
        'hero' => Field::section(Hero::section()),
        'sections' => Field::sections(),
        'seo' => Field::group([
            'title' => Field::text('Title in search results')->max(120),
            'description' => Field::text('Description in search results')->max(400),
            'image' => Field::picture('Picture when the page is shared'),
        ], 'Search engines and sharing'),
    ]);
