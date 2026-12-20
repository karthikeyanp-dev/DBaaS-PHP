{{--
    The top of every page, as mockup 01-Home draws it: the dark contact bar, then the menu bar, which stays in view.
    The header element is "contents", so the menu bar sticks for the whole page, not only for the height of the header,
    and the contact bar is still part of the header (docs/decisions.md, "Accessibility").

    From 1121 px the menu is a bar with drop-downs: they open under the mouse or with the arrow button beside the item
    (resources/js/site.ts), and without the script under the mouse or while the keyboard is inside. Up to 1120 px it is
    a button that opens the whole menu, made of <details>, so it opens without the script too. The contact bar needs an
    email address, a phone number and a phone link (docs/site-behaviour.md, "Header, footer and cookies").

    The search link is a magnifying glass before the button, and on phones the last line of the menu. Its words are
    wording.search.linkLabel: read out for the glass, shown in the phone menu; without them there is no search link.

    <x-site.header :shared="$shared" />
--}}
@props(['shared'])
@php
    $site = is_array($shared['site'] ?? null) ? $shared['site'] : [];
    $menu = is_array($shared['menu'] ?? null) ? $shared['menu'] : [];
    $spoken = is_array($shared['spoken'] ?? null) ? $shared['spoken'] : [];
    $items = is_array($menu['mainMenu'] ?? null) ? $menu['mainMenu'] : [];
    $button = is_array($menu['headerButton'] ?? null) ? $menu['headerButton'] : [];
    $hasButton = ($button['href'] ?? null) !== null && trim((string) ($button['label'] ?? '')) !== '';
    $hasContacts = trim((string) ($site['email'] ?? '')) !== '' && trim((string) ($site['phone'] ?? '')) !== ''
        && trim((string) ($site['phoneLink'] ?? '')) !== '';
    $note = trim((string) ($site['topBarNote'] ?? ''));
    $searchLabel = trim((string) ($shared['wording']['search']['linkLabel'] ?? ''));
    $onSearch = ($shared['current'] ?? null) === '/search';
    $subMenu = fn (array $item): string => str_replace('{name}', (string) ($item['link']['label'] ?? ''), (string) ($spoken['subMenu'] ?? ''));
@endphp
<header class="contents">
    @if ($hasContacts)
        <div class="bg-deep text-14 text-on-dark">
            <div class="mx-auto flex max-w-page flex-wrap items-center justify-between gap-x-20 gap-y-8 px-24 py-9">
                <div class="flex flex-wrap items-center gap-x-22 gap-y-6">
                    <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-8 text-on-dark no-underline hover:text-white">
                        <x-cms.icon name="mail" class="size-16 shrink-0" />{{ $site['email'] }}
                    </a>
                    <a href="{{ $site['phoneLink'] }}" class="flex items-center gap-8 text-on-dark no-underline hover:text-white">
                        <x-cms.icon name="phone" class="size-16 shrink-0" />{{ $site['phone'] }}
                    </a>
                </div>
                @if ($note !== '')
                    <p class="flex items-center gap-8 max-640:hidden">
                        <x-cms.icon name="clock" class="size-16 shrink-0" />{{ $note }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    <div class="sticky top-0 z-20 border-b border-line bg-white/96">
        <div class="mx-auto flex min-h-78 max-w-page items-center gap-28 px-24">
            <a href="/" aria-label="{{ trim(($site['companyName'] ?? '').' '.($menu['homeLabel'] ?? '')) }}" class="flex shrink-0 items-center no-underline">
                @if (is_array($site['logoOnLight'] ?? null))
                    <x-cms.picture :picture="$site['logoOnLight']" sizes="151px" priority class="block h-24 w-auto" />
                @else
                    <span class="font-heading text-22 font-bold text-ink">{{ $site['companyName'] ?? '' }}</span>
                @endif
            </a>

            @if ($items !== [])
                <nav aria-label="{{ $spoken['menu'] ?? '' }}" class="hidden flex-1 justify-center 1120:flex">
                    <ul class="flex flex-wrap items-center gap-x-22">
                        @foreach ($items as $item)
                            @php($children = is_array($item['children'] ?? null) ? $item['children'] : [])
                            <li @if ($children !== []) class="relative flex items-center" data-dropdown @endif>
                                <x-site.menu-link :item="$item" @class([
                                    'block py-8 text-small no-underline hover:text-brand',
                                    'font-semibold text-brand' => $item['within'] ?? false,
                                    'font-medium text-ink' => ! ($item['within'] ?? false),
                                ]) />
                                @if ($children !== [])
                                    <button type="button" aria-expanded="false" aria-controls="menu-{{ $item['id'] }}" aria-label="{{ $subMenu($item) }}"
                                        class="flex h-40 w-24 cursor-pointer items-center justify-center text-brand" data-dropdown-button>
                                        <x-cms.icon name="chevron-down" class="size-14 shrink-0 transition-transform" />
                                    </button>
                                    <div id="menu-{{ $item['id'] }}" class="dropdown absolute top-full left-1/2 z-30 w-288 -translate-x-1/2 rounded-chip border border-line bg-white p-8 shadow-lift">
                                        <x-site.sub-menu :items="$children" />
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            @if ($searchLabel !== '')
                <a href="/search" aria-label="{{ $searchLabel }}" @if ($onSearch) aria-current="page" @endif
                    @class(['-mr-14 ml-auto hidden size-44 shrink-0 items-center justify-center rounded-full no-underline transition hover:bg-tint hover:text-brand 1120:flex', 'text-brand' => $onSearch, 'text-ink' => ! $onSearch])>
                    <x-cms.icon name="search" class="size-20 shrink-0" />
                </a>
            @endif

            @if ($hasButton)
                <a href="{{ $button['href'] }}" @if ($button['newTab'] ?? false) target="_blank" rel="noopener" @endif
                    class="ml-auto hidden shrink-0 items-center gap-8 rounded-full bg-brand px-22 py-12 text-small font-semibold whitespace-nowrap text-white no-underline transition hover:bg-brand-hover hover:text-white 1120:inline-flex">
                    {{ $button['label'] }}
                    <x-cms.icon name="arrow-right" class="size-18 shrink-0" />
                </a>
            @endif

            @if ($items !== [] || $hasButton || $searchLabel !== '')
                <details class="group ml-auto 1120:hidden" data-phone-menu>
                    <summary class="flex size-48 cursor-pointer list-none items-center justify-center rounded-chip bg-deep text-white [&::-webkit-details-marker]:hidden">
                        <x-cms.icon name="menu" class="size-22 group-open:hidden" />
                        <x-cms.icon name="close" class="hidden size-22 group-open:block" />
                        <span class="sr-only">
                            <span class="group-open:hidden">{{ $spoken['openMenu'] ?? '' }}</span>
                            <span class="hidden group-open:inline">{{ $spoken['closeMenu'] ?? '' }}</span>
                        </span>
                    </summary>
                    <nav aria-label="{{ $spoken['menu'] ?? '' }}" class="absolute inset-x-0 top-full max-h-[calc(100dvh-78px)] overflow-y-auto border-b border-line bg-white shadow-lift">
                        <ul class="mx-auto max-w-page px-24 pt-8 pb-24">
                            @foreach ($items as $item)
                                @php($children = is_array($item['children'] ?? null) ? $item['children'] : [])
                                <li class="relative border-b border-line">
                                    <x-site.menu-link :item="$item" @class([
                                        'block py-12 text-base no-underline hover:text-brand',
                                        'pr-56' => $children !== [],
                                        'font-semibold text-brand' => $item['within'] ?? false,
                                        'font-medium text-ink' => ! ($item['within'] ?? false),
                                    ]) />
                                    @if ($children !== [])
                                        <details class="group/sub">
                                            <summary aria-label="{{ $subMenu($item) }}" class="absolute top-0 right-0 flex size-48 cursor-pointer list-none items-center justify-center text-brand [&::-webkit-details-marker]:hidden">
                                                <x-cms.icon name="chevron-down" class="size-20 shrink-0 transition-transform group-open/sub:rotate-180" />
                                            </summary>
                                            <div class="pb-12">
                                                <x-site.sub-menu :items="$children" phone />
                                            </div>
                                        </details>
                                    @endif
                                </li>
                            @endforeach
                            @if ($searchLabel !== '')
                                <li class="border-b border-line">
                                    <a href="/search" @if ($onSearch) aria-current="page" @endif @class([
                                        'flex items-center gap-10 py-12 text-base no-underline hover:text-brand',
                                        'font-semibold text-brand' => $onSearch,
                                        'font-medium text-ink' => ! $onSearch,
                                    ])>
                                        <x-cms.icon name="search" class="size-18 shrink-0" />{{ $searchLabel }}
                                    </a>
                                </li>
                            @endif
                            @if ($hasButton)
                                <li class="pt-20">
                                    <a href="{{ $button['href'] }}" @if ($button['newTab'] ?? false) target="_blank" rel="noopener" @endif
                                        class="flex items-center justify-center gap-8 rounded-full bg-brand px-22 py-12 font-semibold text-white no-underline transition hover:bg-brand-hover hover:text-white">
                                        {{ $button['label'] }}
                                        <x-cms.icon name="arrow-right" class="size-18 shrink-0" />
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </nav>
                </details>
            @endif
        </div>
    </div>
</header>
