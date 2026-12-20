<?php

// A policy or statement (docs/content-model.md, "policy"), drawn as mockup 09-Policy-GDPR: its heading and dates, the
// long text with "On this page" made from its large headings, a PDF to download and related documents. It has no top
// of the page and no sections.

use App\Cms\DocumentType;
use App\Cms\Field;

return DocumentType::define('policy', 'Policy')
    ->fields([
        'title' => Field::text('Name of the policy')->max(120)->required()->help('The heading of the page.'),
        'eyebrow' => Field::text('Small label')->max(80)->help('Such as “Data protection policy 2025 to 2026”.'),
        'effectiveDate' => Field::date('In force since'),
        'nextReview' => Field::date('Next review'),
        'owner' => Field::text('Owner')->max(80)->help('Such as “Data Protection Officer”.'),
        'version' => Field::text('Version')->max(20),
        'body' => Field::longText('Text of the policy')->required()
            ->help('The large headings make the list “On this page”.'),
        'pdf' => Field::file('PDF to download')->accepts('pdf'),
        'relatedDocuments' => Field::list('Related documents')->one('Document')->max(10)->item([
            'label' => Field::text('Words of the link')->max(120)->required(),
            'file' => Field::file('File')->accepts('pdf')->required(),
        ]),
        'seo' => Field::seo(),
    ]);
