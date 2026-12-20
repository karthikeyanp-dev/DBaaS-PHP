{{--
    A row of certificate badges (sections/BadgeStrip.php), as mockup 01-Home draws its "Accreditations": a short
    heading, the badges, and a link to all of them, wrapping onto more lines on small screens. Visitors get nothing when
    no chosen certificate is live with a badge.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $badges = array_values(array_filter(
        is_array($section['certificates'] ?? null) ? $section['certificates'] : [],
        fn (mixed $certificate): bool => is_array($certificate) && is_array($certificate['badge'] ?? null),
    ));
    $background = $section['background'] ?? 'tint';
@endphp
@if ($badges !== [] || $edit !== null)
    <section
        {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'badgeStrip') }}
        @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
        @class(['border-b border-line', 'bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
    >
        <div class="mx-auto flex max-w-page flex-wrap items-center justify-between gap-24 px-24 py-36">
            <x-cms.text :value="$section['heading'] ?? null" :path="$path.'.heading'" :edit="$edit"
                class="m-0 max-w-220 text-small font-semibold text-deep" />
            <ul {{ EditMarks::field($edit, $path.'.certificates', 'references') }} class="m-0 flex list-none flex-wrap items-center gap-18 p-0">
                @foreach ($badges as $certificate)
                    <li><x-cms.picture :picture="$certificate['badge']" sizes="72px" class="block size-72 object-contain" /></li>
                @endforeach
            </ul>
            <x-cms.link-button :link="is_array($section['link'] ?? null) ? [...$section['link'], 'style' => 'text'] : ['style' => 'text']"
                :path="$path.'.link'" :edit="$edit" />
        </div>
    </section>
@endif
