<?php

// An ISO standard, security accreditation or commitment (docs/content-model.md, "certificate", with the renames at its
// top: `name` is `title`, and where it shows is chosen in each section). Its status (draft or live) and place in the
// list are columns beside these fields, and so is the certificate PDF, which is private (App\Models\Certificate).

use App\Cms\DocumentType;
use App\Cms\Field;

return DocumentType::define('certificate', 'Certificate', hasAddress: false)
    ->fields([
        'title' => Field::text('Name')->max(80)->required()->help('Such as “ISO 9001” or “Cyber Essentials Plus”.'),
        'subtitle' => Field::text('What it covers')->max(120)->help('Such as “Quality management”.'),
        'standardCode' => Field::text('Standard code')->max(60)->help('Such as “ISO/IEC 27001:2022”.'),
        'kind' => Field::choice(['iso' => 'ISO standard', 'security' => 'Security', 'commitment' => 'Commitment'], 'Kind')
            ->default('iso')->required(),
        'badge' => Field::picture('Badge')->required(),
        'issuer' => Field::text('Issued by')->max(120),
        'summary' => Field::paragraph('Summary')->max(400)->help('One or two sentences on its card.'),
        'validUntil' => Field::date('Valid until'),
    ]);
