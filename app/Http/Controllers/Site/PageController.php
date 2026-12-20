<?php

namespace App\Http\Controllers\Site;

use App\Cms\Draw;
use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Response;

/**
 * A page of the website for visitors: what is published at this exact address, matched case by case
 * (/Software-services is not /software-services). The home page is "/" only; /home is not an address.
 */
class PageController extends Controller
{
    /** One part of an address; the reserved names belong to the website itself. */
    public const string SLUG = '(?!(?:home|admin|up|livewire|filament|build|media|page-cache|storage|host-check)$)[A-Za-z0-9][A-Za-z0-9-]{0,199}';

    public function __invoke(?string $slug = null): Response
    {
        $document = Document::query()->live()
            ->where('kind', 'page')
            ->where('live_slug', $slug ?? Document::HOME)
            ->first();

        abort_if($document === null, 404);

        return response(Draw::page($document))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
