<?php

namespace Tests\Support;

use App\Cms\Documents;
use App\Cms\Sections;
use App\Models\Document;

/** Pages for tests: a home page with a hero, a cards grid and a call to action, as a draft or live. */
final class Pages
{
    /** @return array<string, mixed> */
    public static function content(): array
    {
        return Documents::get('page')->create([
            'title' => 'Home',
            'hero' => [
                'eyebrow' => 'Future-ready IT services',
                'heading' => 'Tech powerhouse.',
                'accentLine' => 'Design visionaries.',
                'lead' => 'Engineered for operational excellence.',
                'variant' => 'dark',
                'beside' => 'none',
                'buttons' => [['link' => ['to' => '#services', 'label' => 'Explore services', 'style' => 'outline']]],
            ],
            'sections' => [
                Sections::get('cardsGrid')->create([
                    'intro' => ['eyebrow' => 'Value propositions', 'heading' => 'Core operational principles'],
                    'variant' => 'numbered',
                    'columns' => '4',
                    'background' => 'tint',
                    'cards' => [
                        ['icon' => 'bar-chart', 'title' => 'Cost-efficient IT outsourcing', 'text' => 'Turn expenses into investments.'],
                        ['icon' => 'eye', 'title' => 'Precision digital visualisation', 'text' => 'Clear visual experiences.'],
                        ['icon' => 'shield-check', 'title' => 'Proactive 24/7 security', 'text' => 'Continuous monitoring.'],
                    ],
                ]),
                Sections::get('cta')->create([
                    'heading' => 'Ready to modernise your infrastructure?',
                    'text' => 'Tell us about your upcoming project.',
                    'buttons' => [['link' => ['to' => 'tel:+447480080202', 'label' => 'Call +44 7480 080202', 'style' => 'primary']]],
                ]),
            ],
        ]);
    }

    /** @param  array<string, mixed>|null  $content */
    public static function make(string $slug = Document::HOME, bool $live = false, ?array $content = null, string $kind = 'page'): Document
    {
        $document = new Document;
        $document->kind = $kind;
        $document->draft_slug = Documents::get($kind)->hasAddress ? $slug : null;
        $document->draft = $content ?? self::content();

        if ($live) {
            $document->live_slug = $document->draft_slug;
            $document->published = $document->draft;
            $document->published_version = 1;
            $document->published_at = now();
        }

        $document->save();

        return $document;
    }

    /**
     * A document of another kind, made from its definition, live or a draft: a service, a policy, or one of the parts
     * on every page (site, menu, wording).
     *
     * @param  array<string, mixed>  $content
     */
    public static function document(string $kind, array $content, string $slug = '', bool $live = true): Document
    {
        return self::make($slug, $live, Documents::get($kind)->create($content), $kind);
    }

    /**
     * The company details and the menu of a small website, live: a main menu with a sub-menu, a header button, a
     * footer column, policy links and a phone bar.
     *
     * @param  array<string, string>  $pages  menu label => document id
     * @return array{site: Document, menu: Document}
     */
    public static function siteParts(array $pages = []): array
    {
        $item = fn (string $label, string $id, array $children = []): array => ['link' => ['to' => ['document' => $id], 'label' => $label], 'children' => $children];
        $items = [];
        foreach ($pages as $label => $id) {
            $items[] = $item($label, $id);
        }

        return [
            'site' => self::document('site', [
                'companyName' => 'DBaaS Ltd',
                'address' => ['line1' => '34 Snow Hill', 'town' => 'Wolverhampton', 'postcode' => 'WV2 4AG', 'country' => 'United Kingdom'],
                'footerText' => 'A UK-based provider of integrated IT, cloud and digital solutions.',
                'phone' => '+44 7480 080202',
                'phoneLink' => 'tel:+447480080202',
                'email' => 'admin@dbaasltd.com',
                'topBarNote' => 'Enquiries answered within 3 hours',
                'social' => [['network' => 'linkedin', 'address' => 'https://www.linkedin.com/company/dbaasltd-uk']],
                'seo' => ['titleEnding' => '| DBaaS Ltd', 'description' => 'IT and digital services.'],
                'notFound' => ['heading' => 'Page not found', 'text' => 'This page is not here.', 'buttons' => [['link' => ['to' => '/', 'label' => 'Go to the home page']]]],
            ]),
            'menu' => self::document('menu', [
                'mainMenu' => $items,
                'headerButton' => ['to' => '/get-quote', 'label' => 'Get a quote'],
                'footerColumns' => [['heading' => 'Company', 'links' => $items]],
                'policyLinks' => $items,
                'copyrightText' => '© 2026 DBaaS Limited.',
                'phoneBar' => ['button' => ['to' => '/get-quote', 'label' => 'Get a quote', 'style' => 'text']],
            ]),
        ];
    }

    /** @return list<string> the path of the cards of the first section */
    public static function cardsPath(Document $document): array
    {
        return ['sections', $document->draft['sections'][0]['id'], 'cards'];
    }
}
