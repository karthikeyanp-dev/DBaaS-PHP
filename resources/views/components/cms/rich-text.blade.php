{{--
    Long text (App\Cms\RichText) as App\Cms\PageData gives it: paragraphs, headings and lists, styled by .rich-text
    (resources/css/site.css). Headings get the anchors in $anchors (by their place in $blocks), so a list of parts can
    link to them. Changing it in place comes with the long-text editor (Phase 5).

    <x-cms.rich-text :blocks="$section['content']" class="text-base" />
--}}
@use('App\Cms\RichTextHtml')
@props(['blocks' => [], 'anchors' => []])
@php($newTab = (string) ($spoken['newTab'] ?? ''))
<div {{ $attributes->class(['rich-text']) }}>
    @foreach (is_array($blocks) ? $blocks : [] as $position => $block)
        @switch($block['type'] ?? null)
            @case('heading')
                @php($level = in_array($block['level'] ?? null, [2, 3, 4], true) ? $block['level'] : 2)
                <h{{ $level }} @isset($anchors[$position]) id="{{ $anchors[$position] }}" @endisset>{!! RichTextHtml::inlines($block['content'] ?? [], $newTab) !!}</h{{ $level }}>
                @break
            @case('list')
                @php($tag = ($block['ordered'] ?? false) === true ? 'ol' : 'ul')
                <{{ $tag }}>
                    @foreach (is_array($block['items'] ?? null) ? $block['items'] : [] as $item)
                        <li>{!! RichTextHtml::inlines($item, $newTab) !!}</li>
                    @endforeach
                </{{ $tag }}>
                @break
            @default
                <p>{!! RichTextHtml::inlines($block['content'] ?? [], $newTab) !!}</p>
        @endswitch
    @endforeach
</div>
