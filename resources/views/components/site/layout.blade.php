{{--
    The frame of every page of the website: the head, the skip link, the header with its contact bar, the page itself,
    the footer and the bar at the bottom of phones, and for visitors the cookie notice. In the editor's canvas ($edit
    set) it adds the canvas's script and styles (resources/js/canvas.ts); visitors get neither. The header and footer
    are drawn but not changed here: the menu is changed in its own window (Phase 5).

    <x-site.layout :shared="$shared" :edit="$edit" :title="$title" :description="$description"> … </x-site.layout>
    noindex keeps the page out of search engines (the search page).

    $shared: what App\Cms\Draw gives every template.
--}}
@props(['shared', 'edit' => null, 'title' => '', 'description' => '', 'noindex' => false])
@php($spoken = is_array($shared['spoken'] ?? null) ? $shared['spoken'] : [])
<!DOCTYPE html>
<html lang="en-GB" @if ($edit !== null) data-cms-canvas @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if (trim($description) !== '')
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($noindex)
        <meta name="robots" content="noindex">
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
