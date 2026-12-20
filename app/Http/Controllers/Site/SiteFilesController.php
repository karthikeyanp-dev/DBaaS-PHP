<?php

namespace App\Http\Controllers\Site;

use App\Cms\Seo;
use App\Models\Document;
use Illuminate\Http\Response;

/**
 * robots.txt and sitemap.xml (docs/site-behaviour.md, "Pages, breadcrumbs and SEO"). Search engines are kept out of
 * everything unless SITE_ENV is production. The sitemap lists every live page, service and policy at its address.
 */
final class SiteFilesController
{
    public function robots(): Response
    {
        $lines = Seo::isProduction()
            ? ['User-agent: *', 'Disallow: /admin', '', 'Sitemap: '.Seo::absolute('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(): Response
    {
        $documents = Document::query()->live()->whereIn('kind', ['page', 'service', 'policy'])
            ->orderBy('live_slug')->get(['live_slug', 'published_at']);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($documents as $document) {
            $xml .= '  <url><loc>'.e(Seo::absolute((string) Document::address($document->live_slug))).'</loc>'
                .($document->published_at === null ? '' : '<lastmod>'.$document->published_at->format('Y-m-d').'</lastmod>')
                ."</url>\n";
        }

        return response($xml.'</urlset>'."\n")
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
