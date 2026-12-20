<?php

// The header, the footer and the bar at the bottom of phones (docs/content-model.md, "menu", with the shorter names of
// its renames): one record, shown on every page. The words of a menu item are those of its link. The main menu has
// three levels at most: an item, its sub-menu, and items under one of those (the cloud platforms under "Cloud
// computing"). A link to a page that is not live is left out, and so is a menu item without one.

use App\Cms\DocumentType;
use App\Cms\Field;

$item = fn (string $label = 'Menu item') => ['link' => Field::link($label)->textOnly()->required()];

return DocumentType::define('menu', 'Menu and footer', hasAddress: false)
    ->fields([
        'mainMenu' => Field::list('Main menu')->one('Menu item')->max(9)->item([
            ...$item(),
            'children' => Field::list('Sub-menu')->one('Menu item')->max(12)->item([
                ...$item(),
                'children' => Field::list('Items under this one')->one('Menu item')->max(8)->item($item()),
            ]),
        ]),
        'headerButton' => Field::link('Button in the header'),
        'homeLabel' => Field::text('Word for the home page')->max(40)->default('Home')
            ->help('The first step in the line that says where a visitor is.'),
        'footerColumns' => Field::list('Footer columns')->one('Column')->max(4)->item([
            'heading' => Field::text('Heading')->max(60)->required(),
            'links' => Field::list('Links')->one('Link')->max(14)->item($item('Link')),
        ]),
        'footerCertificates' => Field::references('certificate', 'Badges in the footer')->max(12),
        'footerFrameworks' => Field::references('logo', 'Government frameworks in the footer')->max(6),
        'policyLinks' => Field::list('Policy links')->one('Link')->max(16)->item($item('Link')),
        'copyrightText' => Field::text('Copyright line')->max(160),
        'phoneBar' => Field::group([
            'callLabel' => Field::text('Call button')->max(24)->default('Call us'),
            'button' => Field::link('Second button')->textOnly(),
        ], 'Bar at the bottom of phones'),
        'spoken' => Field::group([
            'skipLink' => Field::text('Link that skips the menu')->max(60)->default('Skip to content'),
            'menu' => Field::text('Name of the menu')->max(60)->default('Main menu'),
            'openMenu' => Field::text('Button that opens the menu')->max(60)->default('Open menu'),
            'closeMenu' => Field::text('Button that closes the menu')->max(60)->default('Close menu'),
            'subMenu' => Field::text('Button that opens a sub-menu')->max(60)->default('{name} sub-menu')
                ->help('{name} becomes the name of the menu item.'),
            'breadcrumb' => Field::text('Name of the line above the heading')->max(60)->default('You are here'),
            'policies' => Field::text('Name of the policy links')->max(60)->default('Policies'),
            'certificates' => Field::text('Name of the badges')->max(60)->default('Accreditations'),
            'frameworks' => Field::text('Name of the frameworks')->max(60)->default('Government frameworks'),
            'newTab' => Field::text('Said after a link that opens a new tab')->max(60)->default('opens in a new tab'),
        ], 'Words for screen readers'),
    ]);
