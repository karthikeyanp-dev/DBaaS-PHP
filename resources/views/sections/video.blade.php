{{--
    A video with a cover picture (sections/Video.php): a heading, the video at most 960 px wide, and a line below it.
    Nothing of the video loads before a visitor presses play: a file plays in the page, a YouTube or Vimeo address in
    a frame from youtube-nocookie.com or player.vimeo.com (App\Support\VideoPlayer, resources/js/site.ts). Without a
    script the button is a link to the video. A file wins over an address.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@use('App\Support\VideoPlayer')
@php
    $file = is_array($section['video'] ?? null) ? $section['video'] : null;
    $address = trim((string) ($section['embedUrl'] ?? ''));
    $embed = $file === null && $address !== '' ? VideoPlayer::for($address) : null;
    $title = trim((string) ($section['title'] ?? ''));
    $poster = is_array($section['poster'] ?? null) ? [...$section['poster'], 'alt' => ''] : null;
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'video') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    aria-labelledby="{{ $headingId }}"
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto max-w-page px-24 py-104 max-640:py-64"><div class="mx-auto max-w-video">
        <x-cms.text :value="$section['title'] ?? null" :path="$path.'.title'" :edit="$edit" as="h2" :id="$headingId" class="mb-32 text-h2 font-extrabold" />
        <div {{ EditMarks::field($edit, $path.'.embedUrl', 'text') }} class="relative aspect-video w-full overflow-hidden rounded-panel bg-deep" data-video>
            <div {{ EditMarks::field($edit, $path.'.poster', 'picture') }} class="size-full">
                <x-cms.picture :picture="$poster" sizes="(min-width: 1008px) 912px, calc(100vw - 48px)" class="size-full object-cover" />
            </div>
            @if ($file !== null || $embed !== null || $edit !== null)
                <a
                    @if ($file !== null) href="{{ $file['url'] }}" data-video-src="{{ $file['url'] }}" data-video-type="{{ $file['mime'] }}"
                    @elseif ($embed !== null) href="{{ $address }}" data-embed-src="{{ $embed }}" rel="noopener" @endif
                    @if ($title !== '') aria-label="{{ $title }}" @endif
                    {{ EditMarks::field($edit, $path.'.video', 'file') }}
                    class="absolute left-1/2 top-1/2 flex size-80 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-brand shadow-lift transition hover:bg-brand hover:text-white"
                >
                    <span class="ml-4 block size-0 border-y-[11px] border-l-[18px] border-y-transparent border-l-current"></span>
                </a>
            @endif
        </div>
        <x-cms.text :value="$section['caption'] ?? null" :path="$path.'.caption'" :edit="$edit" class="mt-14 text-small text-muted" />
    </div></div>
</section>
