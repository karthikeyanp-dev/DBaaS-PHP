{{--
    The frame of every page of the website: the head, the skip link, the header with its contact bar, the page itself,
    the footer and the bar at the bottom of phones, and for visitors the cookie notice. In the editor's canvas ($edit
    set) it adds the canvas's script and styles (resources/js/canvas.ts); visitors get neither. The header and footer
    are drawn but not changed here: the menu is changed in its own window (Phase 5).

    <x-site.layout :shared="$shared" :edit="$edit"> … </x-site.layout>

    $shared: what App\Cms\Draw gives every template. Its head (App\Cms\Seo) gives the title, the description, the
    canonical address, the robots line, the tab icon, and for visitors the Open Graph tags and the company as schema.org
    data (docs/site-behaviour.md, "Pages, breadcrumbs and SEO").
--}}
@props(['shared', 'edit' => null])
@php
    $spoken = is_array($shared['spoken'] ?? null) ? $shared['spoken'] : [];
    $head = is_array($shared['head'] ?? null) ? $shared['head'] : [];
    $title = (string) ($head['title'] ?? '');
    $description = (string) ($head['description'] ?? '');
    $image = is_array($head['image'] ?? null) ? $head['image'] : null;
@endphp
<!DOCTYPE html>
<html lang="en-GB" @if ($edit !== null) data-cms-canvas @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description !== '')
        <meta name="description" content="{{ $description }}">
    @endif
    @if (($head['robots'] ?? null) !== null)
        <meta name="robots" content="{{ $head['robots'] }}">
    @endif
    @if (($head['canonical'] ?? null) !== null)
        <link rel="canonical" href="{{ $head['canonical'] }}">
    @endif
    @if (is_array($head['icon'] ?? null))
        <link rel="icon" type="{{ $head['icon']['type'] }}" sizes="{{ $head['icon']['sizes'] }}" href="{{ $head['icon']['url'] }}">
    @endif
    @if ($edit === null)
        <meta property="og:type" content="website">
        <meta property="og:locale" content="en_GB">
        @if (($head['siteName'] ?? '') !== '')
            <meta property="og:site_name" content="{{ $head['siteName'] }}">
        @endif
        <meta property="og:title" content="{{ $title }}">
        @if ($description !== '')
            <meta property="og:description" content="{{ $description }}">
        @endif
        @if (($head['canonical'] ?? null) !== null)
            <meta property="og:url" content="{{ $head['canonical'] }}">
        @endif
        @if ($image !== null)
            <meta property="og:image" content="{{ $image['url'] }}">
            <meta property="og:image:width" content="{{ $image['width'] }}">
            <meta property="og:image:height" content="{{ $image['height'] }}">
            @if ($image['alt'] !== '')
                <meta property="og:image:alt" content="{{ $image['alt'] }}">
            @endif
        @endif
        <meta name="twitter:card" content="{{ $image !== null ? 'summary_large_image' : 'summary' }}">
        @if (($head['schema'] ?? '') !== '')
            <script type="application/ld+json">{!! $head['schema'] !!}</script>
        @endif
    @endif
    <x-site.font-preload />
    @vite(['resources/css/site.css', 'resources/js/site.ts'])
    @if ($edit !== null)
        @vite(['resources/css/canvas.css', 'resources/js/canvas.ts'])
    @endif
</head>
<body>
    @if (trim((string) ($spoken['skipLink'] ?? '')) !== '')
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-16 focus:left-16 focus:z-50 focus:rounded-12 focus:bg-white focus:px-16 focus:py-12 focus:font-semibold focus:text-brand focus:shadow-lift">{{ $spoken['skipLink'] }}</a>
    @endif
    @if ($edit === null)
        <x-site.cookie-notice :notice="\App\Cms\CookieNotice::of(is_array($shared['site'] ?? null) ? $shared['site'] : [])" />
    @endif
    <x-site.header :shared="$shared" />
    <main id="main" tabindex="-1" class="outline-none">
        {{ $slot }}
    </main>
    <x-site.footer :shared="$shared" />
    <x-site.phone-bar :shared="$shared" />
</body>
</html>
