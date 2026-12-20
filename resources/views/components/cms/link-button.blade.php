{{--
    A link of the content as a button or a text link, from the array App\Cms\PageData makes. Its look is the link's
    style; `dark` says it stands on dark purple, where buttons find their colours themselves (docs/decisions.md,
    "Design"). Visitors get nothing for a link without words or without a page or file to go to. In the editor its
    words can be typed into, and the link itself opens the link window; it is drawn even when empty, so it can be filled.

    <x-cms.link-button :link="$button['link']" :path="$path.'.buttons.'.$button['id'].'.link'" :edit="$edit" dark />
--}}
@props(['link' => null, 'path', 'edit' => null, 'dark' => false])
@php
    $link = is_array($link) ? $link : null;
    $href = $link['href'] ?? null;
    $label = $link['label'] ?? '';
    $style = in_array($link['style'] ?? null, ['primary', 'outline', 'text'], true) ? $link['style'] : 'primary';
    $classes = match ($style) {
        'text' => 'gap-8 '.($dark ? 'text-lilac hover:text-white' : 'text-brand hover:text-link-hover'),
        'outline' => $dark
            ? 'rounded-full border border-deep-outline px-26 py-15 text-white hover:bg-white hover:text-deep'
            : 'rounded-full border border-outline bg-white px-26 py-15 text-deep hover:bg-tint hover:text-deep',
        default => 'rounded-full bg-brand px-26 py-15 text-white hover:bg-brand-hover hover:text-white',
    };
@endphp
@if ($edit !== null || ($href !== null && trim($label) !== ''))
    <a
        @if ($href !== null) href="{{ $href }}" @endif
        @if ($link['newTab'] ?? false) target="_blank" rel="noopener" @endif
        {{ \App\Cms\EditMarks::field($edit, $path, 'link') }}
        {{ $attributes->class(['inline-flex items-center text-16 font-semibold no-underline transition', $style === 'text' ? '' : 'gap-10 whitespace-nowrap max-640:whitespace-normal', $classes]) }}
    >
        @if (($link['file'] ?? null) === 'pdf')
            <x-cms.icon name="download" class="size-18 shrink-0" />
        @endif
        <x-cms.text :value="$label" :path="$path.'.label'" :edit="$edit" as="span" />
        @if ($link['arrow'] ?? false)
            <x-cms.icon name="arrow-right" class="size-18 shrink-0" />
        @endif
    </a>
@endif
