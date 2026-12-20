<?php

namespace App\Http\Controllers\Site;

use App\Cms\Addresses;
use App\Cms\Draw;
use App\Cms\PageCache;
use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A page of the website for visitors: what is published at this exact address, matched case by case
 * (/Software-services is not /software-services). The home page is "/" only; /home is not an address.
 *
 * The finished page goes into the page cache, so the next visitors get it from Apache without PHP. The generation
 * number is noted before anything is read, so a page drawn while somebody publishes is not kept (App\Cms\PageCache).
 */
class PageController extends Controller
{
    public function __invoke(Request $request, ?string $slug = null): Response
    {
        $generation = PageCache::generation();
        $slug ??= Document::HOME;

        $document = Document::query()->live()
            ->where('kind', 'page')
            ->where('live_slug', $slug)
            ->first();

        abort_if($document === null, 404);

        $html = Draw::page($document);

        if ($request->isMethodCacheable() && $request->getQueryString() === null) {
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
