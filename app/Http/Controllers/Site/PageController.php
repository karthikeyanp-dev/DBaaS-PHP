<?php

namespace App\Http\Controllers\Site;

use App\Cms\Addresses;
use App\Cms\Draw;
use App\Cms\PageCache;
use App\Cms\Redirects;
use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A page, service or policy of the website for visitors: what is published at this exact address, matched case by case
 * (/Software-services is not /software-services). The home page is "/" only; /home is not an address. An old address
 * answers with a 301 that keeps the query string, unless the target has its own; anything else gets the finished
 * "Page not found" page (bootstrap/app.php).
 *
 * The finished page goes into the page cache, so the next visitors get it from Apache without PHP, except a page that
 * changes by itself, such as one with a job board (App\Cms\PageCache::keeps). The generation number is noted before
 * anything is read, so a page drawn while somebody publishes is not kept.
 */
class PageController extends Controller
{
    public function __invoke(Request $request, ?string $slug = null): Response|RedirectResponse
    {
        $generation = PageCache::generation();
        $slug ??= Document::HOME;

        $document = Document::query()->live()->where('live_slug', $slug)->first();

        if ($document === null) {
            $target = Redirects::target($slug);
            abort_if($target === null, 404);
            $query = $request->getQueryString();

            return new RedirectResponse($query !== null && ! str_contains($target, '?') ? "{$target}?{$query}" : $target, 301);
        }

        $html = Draw::page($document);

        if ($request->isMethodCacheable() && $request->getQueryString() === null && PageCache::keeps($document->published ?? [])) {
            PageCache::store($slug, $html, $generation);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /** The pattern of a page's address in a route. */
    public static function slugPattern(): string
    {
        return Addresses::pattern();
    }
}
