<?php

namespace App\Cms;

use App\Media\ShareFiles;

/**
 * What the head of a page tells search engines and the sites it is shared on (docs/site-behaviour.md, "Pages,
 * breadcrumbs and SEO"), from what is published: the title and description, the canonical address, whether search
 * engines may keep it, the share picture, the tab icon and the company as schema.org data.
 *
 * Search engines keep nothing unless SITE_ENV is production (docs/site-behaviour.md, "Environment settings").
 *
 * @phpstan-type Head array{title: string, description: string, canonical: ?string, robots: ?string, siteName: string, image: array{url: string, width: int, height: int, alt: string}|null, icon: array{url: string, type: string, sizes: string}|null, schema: string}
 */
final class Seo
{
    /** A description made from the introduction is whole sentences up to this length. */
    public const int DESCRIPTION_LENGTH = 160;

    /** A policy has no introduction: its first paragraph of at least this length stands in. */
    public const int POLICY_PARAGRAPH = 60;

    public static function isProduction(): bool
    {
        return config('site.env') === 'production';
    }

    /** The website's own address with a path, such as https://www.dbaasltd.com/contact. */
    public static function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }

    /**
     * @param  string|null  $kind  page, service or policy; null for the pages that are not documents (search, 404)
     * @param  array<array-key, mixed>  $content  the published content, as stored
     * @param  array<array-key, mixed>  $page  the same content resolved: pictures as App\Media\PictureData
     * @param  array<array-key, mixed>  $site  the company details, resolved
     * @param  string|null  $address  the page's address; null for a page that should not be kept (search, 404)
     * @param  bool  $pictures  whether to make the share picture and the tab icon: for visitors only
     * @return Head
     */
    public static function head(?string $kind, array $content, array $page, array $site, ?string $address, bool $pictures = true): array
    {
        $seo = is_array($content['seo'] ?? null) ? $content['seo'] : [];
        $defaults = is_array($site['seo'] ?? null) ? $site['seo'] : [];
        $ownTitle = self::text($seo['title'] ?? null);
        $name = self::text($content['title'] ?? null);
        $resolvedSeo = is_array($page['seo'] ?? null) ? $page['seo'] : [];
        $hero = is_array($page['hero'] ?? null) ? $page['hero'] : [];

        return [
            'title' => $ownTitle !== '' ? $ownTitle : trim($name.' '.self::text($defaults['titleEnding'] ?? null)),
            'description' => self::description($kind, $content, $seo, $defaults),
            'canonical' => $address === null ? null : self::absolute($address),
            'robots' => match (true) {
                ! self::isProduction() => 'noindex, nofollow',
                $address === null => 'noindex',
                default => null,
            },
            'siteName' => self::text($site['companyName'] ?? null),
            'image' => $pictures ? self::image([$resolvedSeo['image'] ?? null, $hero['image'] ?? null, $hero['poster'] ?? null, $defaults['image'] ?? null]) : null,
            'icon' => $pictures && is_array($site['browserIcon'] ?? null) ? ShareFiles::icon($site['browserIcon']) : null,
            // Escaped so that nothing in the company details can end the <script> it is written in.
            'schema' => (string) json_encode(self::organization($site), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
        ];
    }

    /**
     * The page's own description, else its introduction, else the one of the company details.
     *
     * @param  array<array-key, mixed>  $content
     * @param  array<array-key, mixed>  $seo
     * @param  array<array-key, mixed>  $defaults
     */
    private static function description(?string $kind, array $content, array $seo, array $defaults): string
    {
        $own = self::text($seo['description'] ?? null);
        if ($own !== '') {
            return $own;
        }

        $introduction = match ($kind) {
            'policy' => self::firstParagraph($content['body'] ?? null),
            'page', 'service' => self::text(is_array($content['hero'] ?? null) ? ($content['hero']['lead'] ?? null) : null),
            default => '',
        };

        return $introduction !== '' ? self::sentences($introduction) : self::text($defaults['description'] ?? null);
    }

    /** The first paragraph of a policy's text that is long enough to describe it. */
    private static function firstParagraph(mixed $body): string
    {
        foreach (is_array($body) ? $body : [] as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'paragraph') {
                $words = self::text(RichText::plainText([$block]));
                if (mb_strlen($words) >= self::POLICY_PARAGRAPH) {
                    return $words;
                }
            }
        }

        return '';
    }

    /**
     * Whole sentences up to DESCRIPTION_LENGTH characters. A first sentence that is longer is cut at a space, with "…".
     */
    public static function sentences(string $text): string
    {
        $text = self::text($text);
        if (mb_strlen($text) <= self::DESCRIPTION_LENGTH) {
            return $text;
        }

        $kept = '';
        foreach (preg_split('/(?<=[.!?])\s+/u', $text) ?: [] as $sentence) {
            $next = $kept === '' ? $sentence : $kept.' '.$sentence;
            if (mb_strlen($next) > self::DESCRIPTION_LENGTH) {
                break;
            }
            $kept = $next;
        }
        if ($kept !== '') {
            return $kept;
        }

        $cut = mb_substr($text, 0, self::DESCRIPTION_LENGTH);
        $space = mb_strrpos($cut, ' ');

        return rtrim(mb_substr($cut, 0, $space === false ? self::DESCRIPTION_LENGTH - 1 : $space), ' ,;:–-').'…';
    }

    /**
     * The first picture that can be shared, as a JPEG (a drawing cannot).
     *
     * @param  list<mixed>  $pictures
     * @return array{url: string, width: int, height: int, alt: string}|null
     */
    private static function image(array $pictures): ?array
    {
        foreach ($pictures as $picture) {
            if (is_array($picture) && ($share = ShareFiles::jpeg($picture)) !== null) {
                return [...$share, 'url' => self::absolute($share['url'])];
            }
        }

        return null;
    }

    /**
     * The company as schema.org Organization data, from the company details only.
     *
     * @param  array<array-key, mixed>  $site
     * @return array<string, mixed>
     */
    private static function organization(array $site): array
    {
        $address = is_array($site['address'] ?? null) ? $site['address'] : [];
        $street = implode(', ', array_filter([self::text($address['line1'] ?? null), self::text($address['line2'] ?? null)]));
        $postal = array_filter([
            'streetAddress' => $street,
            'addressLocality' => self::text($address['town'] ?? null),
            'postalCode' => self::text($address['postcode'] ?? null),
            'addressCountry' => self::text($address['country'] ?? null),
        ]);
        $logo = is_array($site['logoOnLight'] ?? null) ? ($site['logoOnLight']['src'] ?? null) : null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => self::text($site['companyName'] ?? null),
            'legalName' => self::text($site['legalName'] ?? null),
            'url' => self::absolute('/'),
            'logo' => is_string($logo) && $logo !== '' ? self::absolute($logo) : '',
            'email' => self::text($site['email'] ?? null),
            'telephone' => self::text($site['phone'] ?? null),
            'vatID' => self::text($site['vatNumber'] ?? null),
            'address' => $postal === [] ? [] : ['@type' => 'PostalAddress', ...$postal],
            'sameAs' => array_values(array_filter(array_map(
                fn (mixed $link): string => is_array($link) ? self::text($link['address'] ?? null) : '',
                is_array($site['social'] ?? null) ? $site['social'] : [],
            ))),
        ], fn (mixed $value): bool => $value !== '' && $value !== []);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', $value)) : '';
    }
}
