{{--
    The pages below a menu item, and those below them, all in view at once: in a drop-down of the menu bar, or folded
    open in the phone menu ($phone).

    <x-site.sub-menu :items="$item['children']" phone />
--}}
@props(['items' => [], 'phone' => false])
@php
    $link = fn (array $item): array => [
        'block rounded-12 px-12 text-small no-underline hover:bg-tint hover:text-brand',
        'py-10' => $phone,
        'py-6' => ! $phone,
        'font-semibold text-brand' => $item['here'] ?? false,
        'text-body' => ! ($item['here'] ?? false),
    ];
@endphp
<ul>
    @foreach ($items as $item)
        <li>
            <x-site.menu-link :item="$item" @class($link($item)) />
            @if (is_array($item['children'] ?? null) && $item['children'] !== [])
                <ul class="ml-12 border-l border-line pl-8">
                    @foreach ($item['children'] as $child)
                        <li><x-site.menu-link :item="$child" @class($link($child)) /></li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
