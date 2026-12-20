{{--
    The bar at the bottom of phones and tablets, up to 1120 px with the phone menu (docs/decisions.md, "Design"): call
    us and the second button, such as "Get a quote". It is sticky and last on the page. It needs the call words, the
    phone link and the second button (docs/site-behaviour.md, "Header, footer and cookies").

    <x-site.phone-bar :shared="$shared" />
--}}
@props(['shared'])
@php
    $site = is_array($shared['site'] ?? null) ? $shared['site'] : [];
    $bar = is_array($shared['menu']['phoneBar'] ?? null) ? $shared['menu']['phoneBar'] : [];
    $button = is_array($bar['button'] ?? null) ? $bar['button'] : [];
    $call = trim((string) ($bar['callLabel'] ?? ''));
    $phoneLink = trim((string) ($site['phoneLink'] ?? ''));
@endphp
@if ($call !== '' && $phoneLink !== '' && ($button['href'] ?? null) !== null && trim((string) ($button['label'] ?? '')) !== '')
    <div class="sticky bottom-0 z-20 flex gap-10 border-t border-line bg-white px-16 py-10 1120:hidden">
        <a href="{{ $phoneLink }}" class="flex-1 rounded-full border border-brand p-12 text-center font-semibold text-deep no-underline hover:bg-tint hover:text-deep">{{ $call }}</a>
        <a href="{{ $button['href'] }}" @if ($button['newTab'] ?? false) target="_blank" rel="noopener" @endif
            class="flex-1 rounded-full bg-brand p-12 text-center font-semibold text-white no-underline hover:bg-brand-hover hover:text-white">{{ $button['label'] }}</a>
    </div>
@endif
