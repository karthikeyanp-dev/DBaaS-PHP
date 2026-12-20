{{--
    Questions that open to show their answer (sections/Faq.php), as mockup 03-IT-Services draws "Frequently asked
    questions": the heading on the left, the questions on the right, each a <details> that opens without a script,
    the first one open from the start when the section says so.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $items = EditMarks::shown($section['items'] ?? [], $edit);
    $firstOpen = ($section['firstOpen'] ?? true) === true;
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'faq') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto flex max-w-page flex-wrap gap-56 px-24 py-104 max-640:py-64">
        <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="min-w-0 flex-[1_1_340px]" />

        <x-cms.items :path="$path.'.items'" :edit="$edit" class="min-w-0 flex-[2_1_560px]">
            @foreach ($items as $item)
                @php($at = $path.'.items.'.$item['id'])
                <x-cms.item :item="$item" :edit="$edit" class="border-b border-field-line">
                    <details class="group" @if (($firstOpen && $loop->first) || $edit !== null) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-16 py-22 font-heading text-lead font-bold text-ink hover:text-brand [&::-webkit-details-marker]:hidden">
                            <x-cms.text :value="$item['question'] ?? null" :path="$at.'.question'" :edit="$edit" as="span" />
                            <span @class(['flex size-34 shrink-0 items-center justify-center rounded-full text-brand', 'bg-tint' => $background === 'white', 'bg-white' => $background !== 'white'])>
                                <x-cms.icon name="plus" class="size-18 group-open:hidden" />
                                <x-cms.icon name="minus" class="hidden size-18 group-open:block" />
                            </span>
                        </summary>
                        <div {{ EditMarks::field($edit, $at.'.answer', 'longText') }}>
                            <x-cms.rich-text :blocks="$item['answer'] ?? []" class="mb-22 max-w-720 text-16" />
                        </div>
                    </details>
                </x-cms.item>
            @endforeach
        </x-cms.items>
    </div>
</section>
