<?php

// A client, partner or government framework logo (docs/content-model.md, "logo", with `name` as `title`). Its status
// (draft or live) and place in the list are columns beside these fields (App\Models\Logo). A partner may have no
// picture: it shows as a pill with its name.

use App\Cms\DocumentType;
use App\Cms\Field;

return DocumentType::define('logo', 'Logo', hasAddress: false)
    ->fields([
        'title' => Field::text('Name')->max(120)->required()->help('Also the description of the logo.'),
        'kind' => Field::choice(['client' => 'Client', 'partner' => 'Partner', 'framework' => 'Government framework'], 'Kind')
            ->default('client')->required(),
        'image' => Field::picture('Logo'),
    ]);
