{{--
    The link of a menu item or a footer link, as App\Cms\SiteParts gives it: marked as the current page when it is, and
    said to open a new tab when it does ($spoken, shared by App\Cms\Draw). Its classes come from where it stands.

    <x-site.menu-link :item="$item" class="block py-8" />
--}}
@props(['item'])
@php($link = is_array($item['link'] ?? null) ? $item['link'] : [])
<a href="{{ $link['href'] ?? '' }}"
    @if ($item['here'] ?? false) aria-current="page" @endif
    @if ($link['newTab'] ?? false) target="_blank" rel="noopener" @endif
    {{ $attributes }}>{{ $link['label'] ?? '' }}@if (($link['newTab'] ?? false) && trim((string) ($spoken['newTab'] ?? '')) !== '')<span class="sr-only"> ({{ $spoken['newTab'] }})</span>@endif</a>
