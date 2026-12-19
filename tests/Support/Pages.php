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
    public static function make(string $slug = Document::HOME, bool $live = false, ?array $content = null): Document
    {
        $document = new Document;
        $document->kind = 'page';
        $document->draft_slug = $slug;
        $document->draft = $content ?? self::content();

        if ($live) {
            $document->live_slug = $slug;
            $document->published = $document->draft;
            $document->published_version = 1;
            $document->published_at = now();
        }

        $document->save();

        return $document;
    }

    /** @return list<string> the path of the cards of the first section */
    public static function cardsPath(Document $document): array
    {
        return ['sections', $document->draft['sections'][0]['id'], 'cards'];
    }
}
