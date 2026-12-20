{{--
    Cards in a grid (sections/CardsGrid.php), as mockup 01-Home draws its "Core operational principles". As many cards
    stand in a row as fit, up to the number chosen, so fewer cards become wider (docs/decisions.md, "Design"): "Three in
    a row" never shows four, and "Four in a row" shows three until there is plenty of room when the last row would not
    be full. Numbers come from the order and stand on the left when no card has an icon.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $variant = $section['variant'] ?? 'icon';
    $columns = $section['columns'] ?? '3';
    $split = ($section['splitHeading'] ?? false) === true;
    $background = $section['background'] ?? 'white';
    $cards = EditMarks::shown($section['cards'] ?? [], $edit);
    $visible = count(array_filter($cards, fn (array $card): bool => ($card['hidden'] ?? false) !== true));
    $dark = $variant === 'dark' || $background === 'deep';
    $isList = $variant === 'dark' && $split;
    $inRow = $variant === 'horizontal' || $isList;
    $roomyFour = $columns === '4' && ! $split && $visible % 4 > 0;
    $hasIcons = $edit !== null || array_filter($cards, fn (array $card): bool => ($card['icon'] ?? '') !== '') !== [];
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
    $headingId = 'h-'.($section['id'] ?? '');

    $grid = match (true) {
        $isList => 'flex flex-col',
        $roomyFour => 'grid grid-cols-[repeat(auto-fit,minmax(min(100%,300px),1fr))]',
        $split => match ($columns) {
            '4' => 'grid grid-cols-[repeat(auto-fit,minmax(min(100%,180px),1fr))]',
            default => 'grid grid-cols-[repeat(auto-fit,minmax(min(100%,240px),1fr))]',
        },
        default => match ($columns) {
            '2' => 'grid grid-cols-[repeat(auto-fit,minmax(min(100%,460px),1fr))]',
            '4' => 'grid grid-cols-[repeat(auto-fit,minmax(min(100%,250px),1fr))]',
            // A little more than a quarter each, so that there are never four.
            default => 'grid grid-cols-[repeat(auto-fit,minmax(min(100%,max(300px,25%_+_1px)),1fr))]',
        },
    };
    $gap = match (true) {
        $isList => 'gap-14',
        $variant === 'plain' => 'gap-32',
        $variant === 'icon' && $split => 'gap-16',
        default => 'gap-20',
    };
    $framed = 'rounded-card border border-line bg-white transition hover:border-outline hover:shadow-lift';
    $card = match ($variant) {
        'numbered' => "flex flex-col gap-18 p-32 {$framed}",
        'horizontal' => "flex flex-wrap gap-20 p-32 {$framed}",
        'plain' => 'flex flex-col gap-12',
        'dark' => $isList
            ? 'flex flex-row gap-16 rounded-20 border border-deep-line bg-deep-card p-24'
            : 'flex flex-col gap-14 rounded-card border border-deep-line bg-deep-card p-30',
        default => "flex flex-col gap-14 p-28 {$framed}",
    };
    $title = match ($variant) {
        'numbered' => 'text-21',
        'horizontal' => 'text-20',
        'dark' => ($isList ? 'text-lead' : 'text-20').' text-white',
        default => 'text-19'.($dark ? ' text-white' : ''),
    };
    $text = match ($variant) {
        'numbered', 'horizontal' => 'text-16',
        'dark' => 'text-small text-on-dark-2',
        default => 'text-small'.($dark ? ' text-on-dark' : ''),
    };
    $chip = match (true) {
        $isList => 'flex size-44 shrink-0 items-center justify-center rounded-chip bg-deep-line text-lilac',
        $variant === 'dark' => 'flex size-48 shrink-0 items-center justify-center rounded-chip bg-deep text-lilac',
        default => 'flex size-48 shrink-0 items-center justify-center rounded-chip bg-tint text-brand',
    };
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'cardsGrid') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background === 'tint', 'bg-deep' => $background === 'deep'])
>
    {{-- Beside the heading, as the mockups: a list of dark cards 520/420 px (About), cards in a grid 360/520 px (Web services). --}}
    <div @class(['mx-auto max-w-page px-24 py-104 max-640:py-64', 'flex flex-wrap items-start gap-x-56 gap-y-48' => $split])>
        <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :dark="$dark" :id="$headingId"
            @class(['mb-48' => ! $split, 'min-w-0 flex-[1_1_520px]' => $isList, 'min-w-0 flex-[1_1_360px]' => $split && ! $isList]) />

        <x-cms.items :path="$path.'.cards'" :edit="$edit" @class([$grid, $gap, 'min-w-0 flex-[1_1_420px]' => $isList, 'min-w-0 flex-[1.5_1_520px]' => $split && ! $isList])>
            @foreach ($cards as $item)
                @php($number = str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT))
                <x-cms.item :item="$item" :edit="$edit" @class([$card])>
                    @if ($variant === 'numbered')
                        <div @class(['flex items-center', 'justify-between' => $hasIcons])>
                            @if ($hasIcons)
                                <span {{ EditMarks::field($edit, $path.'.cards.'.$item['id'].'.icon', 'icon') }} class="{{ $chip }}">
                                    <x-cms.icon :name="$item['icon'] ?? null" class="size-22 shrink-0" />
                                </span>
                            @endif
                            <span class="font-heading text-small font-bold text-number">{{ $number }}</span>
                        </div>
                    @elseif ($hasIcons)
                        <span {{ EditMarks::field($edit, $path.'.cards.'.$item['id'].'.icon', 'icon') }} class="{{ $chip }}">
                            <x-cms.icon :name="$item['icon'] ?? null" class="size-22 shrink-0" />
                        </span>
                    @endif

                    <div @class(['flex min-w-0 flex-col gap-10', 'flex-[1_1_200px]' => $inRow, 'contents' => ! $inRow])>
                        <x-cms.text :value="$item['title'] ?? null" :path="$path.'.cards.'.$item['id'].'.title'" :edit="$edit" as="h3"
                            @class(['m-0 font-bold leading-snug', $title]) />
                        <x-cms.text :value="$item['text'] ?? null" :path="$path.'.cards.'.$item['id'].'.text'" :edit="$edit" kind="paragraph"
                            @class(['m-0', $text]) />
                        <x-cms.link-button :link="is_array($item['link'] ?? null) ? [...$item['link'], 'style' => 'text'] : ['style' => 'text']"
                            :path="$path.'.cards.'.$item['id'].'.link'" :edit="$edit" :dark="$dark" class="mt-auto self-start" />
                    </div>
                </x-cms.item>
            @endforeach
        </x-cms.items>
    </div>
</section>
