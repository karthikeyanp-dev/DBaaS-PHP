<?php

namespace App\Cms;

use App\Models\Document;
use Illuminate\Support\Facades\DB;

/**
 * Old addresses that answer with a 301 (docs/site-behaviour.md, "Pages, breadcrumbs and SEO"): the prepared ones of
 * the import, those left behind when a page's address changes, and those typed by hand. One that points at a document
 * follows it to wherever it is live now; one whose document is not live, or that would lead to itself, is ignored.
 */
final class Redirects
{
    /** Where an address goes now, or null when it is not an old address. The match is exact, capitals included. */
    public static function target(string $slug): ?string
    {
        $redirect = DB::table('redirects')->where('from_slug', $slug)->first(['document_id', 'target']);
        if ($redirect === null) {
            return null;
        }

        $to = is_string($redirect->document_id)
            ? Document::address(Document::query()->live()->whereKey($redirect->document_id)->value('live_slug'))
            : (is_string($redirect->target) && $redirect->target !== '' ? $redirect->target : null);

        return $to === null || $to === Document::address($slug) ? null : $to;
    }
}
