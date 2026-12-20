{{--
    Points under each other with a number (sections/NumberedList.php), as mockup 03-IT-Services draws "Measurable
    business advantages": the heading on the left, staying in view until the points have passed, the points on the
    right, under the heading when there is no room.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $items = EditMarks::shown($section['items'] ?? [], $edit);
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'numberedList') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto flex max-w-page flex-wrap gap-56 px-24 py-104 max-640:py-64">
        <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="min-w-0 flex-[1_1_420px] self-start 1000:sticky 1000:top-100" />

        <x-cms.items :path="$path.'.items'" :edit="$edit" as="ol" class="m-0 min-w-0 flex-[1_1_480px] list-none p-0">
            @foreach ($items as $item)
                @php($at = $path.'.items.'.$item['id'])
                <x-cms.item :item="$item" :edit="$edit" as="li" class="flex items-baseline gap-20 border-t border-line py-22">
                    <span class="font-heading text-small font-extrabold text-brand" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="min-w-0">
                        <x-cms.text :value="$item['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" class="mb-4 text-19 font-bold" />
                        <x-cms.text :value="$item['text'] ?? null" :path="$at.'.text'" :edit="$edit" kind="paragraph" class="m-0 text-small" />
                    </div>
                </x-cms.item>
            @endforeach
        </x-cms.items>
    </div>
</section>
