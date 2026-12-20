<?php

namespace App\Http\Controllers\Site;

use App\Cms\Draw;
use App\Cms\Search;
use App\Http\Controllers\Controller;
use App\Support\UkDay;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The search page (docs/site-behaviour.md, "Search"). It reads ?q=, which is never stored or logged, and answers with
 * the page drawn with its results. It is hidden from search engines, and the page cache never keeps it.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $query = $request->query('q');
        $query = is_string($query) ? trim(mb_substr($query, 0, Search::LONGEST_QUERY)) : '';
        $words = $query === '' ? null : Search::words($query);

        $html = Draw::search([
            'query' => $query,
            'tooShort' => $query !== '' && $words === null,
            'results' => $words === null ? null : Search::find($words, UkDay::today()),
        ]);

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'no-store, private');
    }
}
