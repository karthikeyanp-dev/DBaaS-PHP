{{--
    The top of a page (App\Cms\Hero), as mockup 01-Home (dark) and 02-About (tint) draw it, with the breadcrumb of the
    page above it (mockup 05-Service-Detail). Its heading is the page's only h1. Beside the heading: nothing, a picture,
    or a video behind its cover picture. The key figures, certificates and contact cards come in Phase 3.

    $section: the hero as App\Cms\PageData gives it. $path: "hero". $shared: see App\Cms\Draw. $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $dark = ($section['variant'] ?? 'tint') === 'dark';
    $beside = $section['beside'] ?? 'none';
    $buttons = EditMarks::shown($section['buttons'] ?? [], $edit);
    $hasEyebrow = $edit !== null || trim((string) ($section['eyebrow'] ?? '')) !== '';
    $frame = ['relative w-full overflow-hidden rounded-panel', 'aspect-4/3 border border-deep-line bg-deep-card' => $dark, 'aspect-5/4 bg-slot' => ! $dark];
    $sizes = '(min-width: 1064px) 548px, calc(100vw - 48px)';
@endphp
<section {{ EditMarks::section($edit, $section, 'hero', 'hero') }} aria-labelledby="page-heading" @class(['bg-deep' => $dark, 'bg-tint' => ! $dark])>
    <div @class(['mx-auto max-w-page px-24 max-640:py-64', 'pt-96 pb-64' => $dark, 'pt-64 pb-88' => ! $dark])>
        <x-site.breadcrumb :shared="$shared ?? []" :dark="$dark" />
        <div class="flex flex-wrap items-center gap-56">
            <div @class(['min-w-0', 'flex-[1_1_520px]' => $dark, 'flex-[1_1_540px]' => ! $dark])>
                @if ($hasEyebrow && $dark)
                    <p class="mb-24 inline-flex items-center gap-10 rounded-full border border-deep-line px-14 py-7 text-14 font-semibold text-lilac">
                        <x-cms.icon name="sparkle" class="size-16 shrink-0" />
                        <x-cms.text :value="$section['eyebrow'] ?? null" :path="$path.'.eyebrow'" :edit="$edit" as="span" />
                    </p>
                @elseif ($hasEyebrow)
                    <x-cms.text :value="$section['eyebrow'] ?? null" :path="$path.'.eyebrow'" :edit="$edit" class="mb-14 text-eyebrow uppercase text-brand" />
                @endif

                <h1 id="page-heading" @class(['tracking-display font-extrabold', 'mb-24 text-h1-home text-white' => $dark, 'mb-22 text-h1 text-ink' => ! $dark])>
                    <x-cms.text :value="$section['heading'] ?? null" :path="$path.'.heading'" :edit="$edit" as="span" />
                    <x-cms.text :value="$section['accentLine'] ?? null" :path="$path.'.accentLine'" :edit="$edit" as="span"
                        @class(['block', 'text-lilac' => $dark, 'text-brand' => ! $dark]) />
                </h1>

                <x-cms.text :value="$section['lead'] ?? null" :path="$path.'.lead'" :edit="$edit" kind="paragraph"
                    @class(['max-640:text-base', 'mb-16 text-20 font-medium text-white' => $dark, 'mb-14 text-21 font-semibold text-deep' => ! $dark]) />
                <x-cms.text :value="$section['body'] ?? null" :path="$path.'.body'" :edit="$edit" kind="paragraph"
                    @class(['max-w-600 text-base text-on-dark-2' => $dark, 'max-w-620 text-lead' => ! $dark]) />

                @if ($buttons !== [] || $edit !== null)
                    <x-cms.items :path="$path.'.buttons'" :edit="$edit" class="mt-36 flex flex-wrap gap-12">
                        @foreach ($buttons as $button)
                            <x-cms.item :item="$button" :edit="$edit">
                                <x-cms.link-button :link="$button['link'] ?? null" :path="$path.'.buttons.'.$button['id'].'.link'" :edit="$edit" :dark="$dark" />
                            </x-cms.item>
                        @endforeach
                    </x-cms.items>
                @endif
            </div>

            @if ($beside === 'image')
                <div @class(['min-w-0', 'flex-[1_1_440px]' => $dark, 'flex-[1_1_420px]' => ! $dark])>
                    <div {{ EditMarks::field($edit, $path.'.image', 'picture') }} @class($frame)>
                        <x-cms.picture :picture="$section['image'] ?? null" :sizes="$sizes" priority class="size-full object-cover" />
                    </div>
                </div>
            @elseif ($beside === 'video')
                @php
                    $video = $section['video'] ?? null;
                    $poster = $section['poster'] ?? null;
                    // The play button has the video's description as its name, so the cover says nothing more.
                    $cover = is_array($poster) && is_array($video) ? [...$poster, 'alt' => ''] : $poster;
                @endphp
                <div @class(['min-w-0', 'flex-[1_1_440px]' => $dark, 'flex-[1_1_420px]' => ! $dark])>
                    <div @class($frame) data-video>
                        <div {{ EditMarks::field($edit, $path.'.poster', 'picture') }} class="size-full">
                            <x-cms.picture :picture="$cover" :sizes="$sizes" priority class="size-full object-cover" />
                        </div>
                        @if (is_array($video) || $edit !== null)
                            <a
                                @if (is_array($video)) href="{{ $video['url'] }}" data-video-src="{{ $video['url'] }}" data-video-type="{{ $video['mime'] }}" aria-label="{{ $video['alt'] }}" @endif
                                {{ EditMarks::field($edit, $path.'.video', 'file') }}
                                class="group absolute left-1/2 top-1/2 flex size-80 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-brand shadow-lift transition hover:bg-brand hover:text-white"
                            >
                                <span class="ml-4 block size-0 border-y-[11px] border-l-[18px] border-y-transparent border-l-current"></span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
