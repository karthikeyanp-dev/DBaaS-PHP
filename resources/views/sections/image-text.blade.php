{{--
    A picture on one side and a text on the other (sections/ImageText.php), the picture on the right or the left; the
    picture goes above the text when there is no room for both. No mockup shows it: it is made from the picture frame
    of the top of a page and the section heading.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $left = ($section['imagePosition'] ?? 'right') === 'left';
    $buttons = EditMarks::shown($section['buttons'] ?? [], $edit);
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
    $hasPicture = $edit !== null || is_array($section['image'] ?? null);
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'imageText') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto flex max-w-page flex-wrap items-center gap-56 px-24 py-104 max-640:py-64">
        @if ($hasPicture)
            <div {{ EditMarks::field($edit, $path.'.image', 'picture') }} @class([
                'relative aspect-5/4 min-w-0 flex-[1_1_420px] overflow-hidden rounded-panel bg-slot',
                '1000:order-last' => ! $left,
            ])>
                <x-cms.picture :picture="$section['image'] ?? null" sizes="(min-width: 1064px) 560px, calc(100vw - 48px)" class="size-full object-cover" />
            </div>
        @endif
        <div class="min-w-0 flex-[1_1_480px]">
            <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-24" />
            <div {{ EditMarks::field($edit, $path.'.body', 'longText') }}>
                <x-cms.rich-text :blocks="$section['body'] ?? []" class="text-base" />
            </div>
            @if ($buttons !== [] || $edit !== null)
                <div class="mt-32">
                    @include('sections.parts.buttons', ['dark' => false])
                </div>
            @endif
        </div>
    </div>
</section>
