{{--
    Key figures (sections/StatsCard.php), as mockup 01-Home draws its "Service commitments": a white card that stands
    half over the dark top of the page, two to four figures in a row, two in a row at 1000 px and below, the icon
    above the figure at 640 px and below. Each figure is a <dl> of its own, because a <dl> may hold only <dt>, <dd> and
    <div> groups of them, and the icon stands beside them.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $stats = EditMarks::shown($section['stats'] ?? [], $edit);
    $count = count($stats);
    $grid = match (true) {
        $count >= 4 => 'grid-cols-4 max-1000:grid-cols-2',
        $count === 3 => 'grid-cols-3 max-1000:grid-cols-1',
        default => 'grid-cols-2 max-640:grid-cols-1',
    };
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'statsCard') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    class="bg-linear-to-b from-deep from-50% to-white to-50%"
>
    <div class="mx-auto max-w-page px-24">
        <x-cms.items :path="$path.'.stats'" :edit="$edit"
            class="grid {{ $grid }} gap-px overflow-hidden rounded-card border border-line bg-line shadow-stats">
            @foreach ($stats as $stat)
                @php($at = $path.'.stats.'.$stat['id'])
                <x-cms.item :item="$stat" :edit="$edit"
                    class="flex items-center gap-18 bg-white px-28 pt-28 pb-30 max-640:flex-col max-640:items-start max-640:gap-12 max-640:px-18 max-640:py-20">
                    <span {{ EditMarks::field($edit, $at.'.icon', 'icon') }} class="flex size-48 shrink-0 items-center justify-center rounded-chip bg-tint text-brand">
                        <x-cms.icon :name="$stat['icon'] ?? null" class="size-22 shrink-0" />
                    </span>
                    <dl class="m-0 flex min-w-0 flex-col-reverse">
                        <dt class="text-14 text-muted">
                            <x-cms.text :value="$stat['label'] ?? null" :path="$at.'.label'" :edit="$edit" as="span" />
                        </dt>
                        <dd class="m-0 mb-2 font-heading text-32 leading-heading font-extrabold tracking-heading text-deep max-640:text-26">
                            <x-cms.text :value="$stat['value'] ?? null" :path="$at.'.value'" :edit="$edit" as="span" />
                        </dd>
                    </dl>
                </x-cms.item>
            @endforeach
        </x-cms.items>
    </div>
</section>
