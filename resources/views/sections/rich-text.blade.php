{{--
    A longer text with headings, lists and links (sections/RichText.php): narrow for reading, or as wide as the text
    column of the design. Changing it in place comes with the long-text editor (Phase 5).

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php($background = $section['background'] ?? 'white')
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'richText') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto max-w-page px-24 py-64 max-640:py-48">
        <div {{ EditMarks::field($edit, $path.'.content', 'longText') }} @class(['max-w-720' => ($section['width'] ?? 'narrow') === 'narrow', 'max-w-text' => ($section['width'] ?? 'narrow') !== 'narrow'])>
            <x-cms.rich-text :blocks="$section['content'] ?? []" class="text-base" />
        </div>
    </div>
</section>
