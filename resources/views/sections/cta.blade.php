{{--
    A call to action (sections/Cta.php): the dark purple band at the end of mockup 01-Home, or the light panel with an
    upright cover of mockup 02-About (the company profile).

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $panel = ($section['variant'] ?? 'band') === 'panel';
    $buttons = EditMarks::shown($section['buttons'] ?? [], $edit);
    $headingId = 'h-'.($section['id'] ?? '');
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'cta') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    aria-labelledby="{{ $headingId }}"
    class="bg-white"
>
    @if ($panel)
        <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
            <div class="flex flex-wrap items-center gap-40 rounded-32 bg-tint p-48 max-640:px-22 max-640:py-32">
                <div {{ EditMarks::field($edit, $path.'.image', 'picture') }} class="aspect-3/4 flex-[0_1_260px] overflow-hidden rounded-tile border border-line bg-white">
                    <x-cms.picture :picture="$section['image'] ?? null" sizes="260px" class="size-full object-contain" />
                </div>
                <div class="min-w-0 flex-[1_1_420px]">
                    <x-cms.text :value="$section['eyebrow'] ?? null" :path="$path.'.eyebrow'" :edit="$edit" class="mb-14 text-eyebrow uppercase text-brand" />
                    <x-cms.text :value="$section['heading'] ?? null" :path="$path.'.heading'" :edit="$edit" as="h2" :id="$headingId"
                        class="mb-14 text-34 leading-snug font-extrabold" />
                    <x-cms.text :value="$section['text'] ?? null" :path="$path.'.text'" :edit="$edit" kind="paragraph" class="mb-28" />
                    @include('sections.parts.buttons', ['dark' => false])
                </div>
            </div>
        </div>
    @else
        <div class="mx-auto max-w-page px-24 pt-24 pb-104 max-640:pb-64">
            <div class="flex flex-wrap items-center justify-between gap-32 rounded-32 bg-deep px-64 py-72 max-640:px-22 max-640:py-32">
                <div class="min-w-0 max-w-680 flex-[1_1_520px]">
                    <x-cms.text :value="$section['heading'] ?? null" :path="$path.'.heading'" :edit="$edit" as="h2" :id="$headingId"
                        class="mb-14 text-40 leading-heading font-extrabold text-white max-640:text-29" />
                    <x-cms.text :value="$section['text'] ?? null" :path="$path.'.text'" :edit="$edit" kind="paragraph" class="m-0 text-lead text-on-dark" />
                </div>
                @include('sections.parts.buttons', ['dark' => true])
            </div>
        </div>
    @endif
</section>
