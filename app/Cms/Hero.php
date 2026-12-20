<?php

namespace App\Cms;

/**
 * The top of a page (docs/content-model.md, "Hero", with the renames at its top: `aside.type` is `beside`, and what
 * stands beside the heading sits next to it). Every page and service has exactly one, and its heading is the page's
 * only h1, so it is not in the section gallery. Template: resources/views/sections/hero.blade.php.
 */
final class Hero
{
    private static ?Section $section = null;

    public static function section(): Section
    {
        return self::$section ??= self::define();
    }

    private static function define(): Section
    {
        $beside = fn (string ...$kinds) => ['beside', array_values($kinds)];

        return Section::define('hero', 'Top of the page')
            ->help('The main heading, a short introduction and something beside it.')
            ->fields([
                'eyebrow' => Field::text('Small label')->max(80),
                'heading' => Field::text('Main heading')->max(120)->required()
                    ->help('One clear sentence. Search engines read it first.'),
                'accentLine' => Field::text('Second line of the heading')->max(80),
                'lead' => Field::paragraph('Introduction')->max(400),
                'body' => Field::paragraph('Text')->max(800),
                'buttons' => Field::buttons(),
                'image' => Field::picture('Picture')->when(...$beside('image')),
                'video' => Field::file('Video')->accepts('video')->when(...$beside('video')),
                'poster' => Field::picture('Cover picture')->help('Shown until a visitor presses play.')
                    ->when(...$beside('video')),
                'stats' => Field::group([
                    'title' => Field::text('Title')->max(80),
                    'items' => Field::list('Figures')->one('Figure')->max(6)->item([
                        'label' => Field::text('What it is')->max(60)->required(),
                        'value' => Field::text('Figure')->max(20)->required(),
                    ]),
                ], 'Key figures')->when(...$beside('stats')),
                'badges' => Field::references('certificate', 'Certificates')->max(9)->when(...$beside('badges')),
                'contactCards' => Field::list('Contact cards')->one('Contact card')->max(4)->item([
                    'kind' => Field::choice(['email' => 'Email', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp'], 'Way to get in touch')
                        ->required()->help('The address and the number come from the company details.'),
                    'label' => Field::text('Words')->max(60)->required(),
                    'sublabel' => Field::text('Second line')->max(80),
                ])->when(...$beside('contactCards')),
            ])
            ->options([
                'variant' => Field::choice(['tint' => 'Light tint', 'dark' => 'Dark purple'], 'Background')->default('tint'),
                'beside' => Field::choice([
                    'none' => 'Nothing',
                    'image' => 'A picture',
                    'video' => 'A video',
                    'stats' => 'Key figures',
                    'badges' => 'Certificates',
                    'contactCards' => 'Contact cards',
                ], 'Beside the heading')->default('none'),
            ])
            ->sample([
                'eyebrow' => 'A small label',
                'heading' => 'The main heading of the page',
                'accentLine' => 'A second line',
                'lead' => 'One sentence that says what the page is about.',
                'body' => 'A few sentences with more detail.',
                'buttons' => [
                    ['link' => ['to' => '#example', 'label' => 'First button', 'style' => 'primary', 'arrow' => true]],
                    ['link' => ['to' => '#example', 'label' => 'Second button', 'style' => 'outline']],
                ],
                'variant' => 'tint',
                'beside' => 'none',
            ]);
    }
}
