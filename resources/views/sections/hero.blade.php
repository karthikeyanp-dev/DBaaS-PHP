{{--
    The top of a page (App\Cms\Hero), as mockup 01-Home (dark) and 02-About (tint) draw it, with the breadcrumb of the
    page above it (mockup 05-Service-Detail). Its heading is the page's only h1. Beside the heading: nothing, a picture,
    a video behind its cover picture, key figures on a dark panel (03-IT-Services) or certificate badges
    (07-Accreditations). Contact cards stand under the text instead (08-Contact), with the address and number of the
    company details; a card whose address is missing is left out.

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
    $site = is_array($shared['site'] ?? null) ? $shared['site'] : [];
    $cards = [];
    if ($beside === 'contactCards') {
        foreach (EditMarks::shown($section['contactCards'] ?? [], $edit) as $card) {
            [$href, $value, $icon] = match ($card['kind'] ?? null) {
                'email' => [($site['email'] ?? '') !== '' ? 'mailto:'.$site['email'] : null, $site['email'] ?? '', 'mail'],
                'phone' => [($site['phoneLink'] ?? '') !== '' ? $site['phoneLink'] : null, $site['phone'] ?? '', 'phone'],
                'whatsapp' => [($site['whatsapp'] ?? '') !== '' ? $site['whatsapp'] : null, '', 'chat'],
                default => [null, '', 'chat'],
            };
            $value = trim((string) ($card['sublabel'] ?? '')) !== '' ? $card['sublabel'] : $value;
            if ($href !== null || $edit !== null) {
                $cards[] = [...$card, 'href' => $href, 'value' => $value, 'icon' => $icon];
            }
        }
    }
    $badges = $beside === 'badges' ? array_values(array_filter(
        is_array($section['badges'] ?? null) ? $section['badges'] : [],
        fn (mixed $certificate): bool => is_array($certificate) && is_array($certificate['badge'] ?? null),
    )) : [];
    $figures = $beside === 'stats' ? EditMarks::shown($section['stats']['items'] ?? [], $edit) : [];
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
                    {{-- 36 px under a dark hero (Home), 32 px under a light one, as in the mockups. Each button fills its
                         item, so a button beside an outlined one is as tall as it. --}}
                    <x-cms.items :path="$path.'.buttons'" :edit="$edit" @class(['flex flex-wrap gap-12', 'mt-36' => $dark, 'mt-32' => ! $dark])>
                        @foreach ($buttons as $button)
                            <x-cms.item :item="$button" :edit="$edit" class="flex">
                                <x-cms.link-button :link="$button['link'] ?? null" :path="$path.'.buttons.'.$button['id'].'.link'" :edit="$edit" :dark="$dark" />
                            </x-cms.item>
                        @endforeach
                    </x-cms.items>
                @endif

                @if ($cards !== [] || ($beside === 'contactCards' && $edit !== null))
                    <x-cms.items :path="$path.'.contactCards'" :edit="$edit" class="mt-32 grid grid-cols-[repeat(auto-fit,minmax(min(100%,260px),1fr))] gap-16">
                        @foreach ($cards as $card)
                            @php $at = $path.'.contactCards.'.$card['id']; @endphp
                            <x-cms.item :item="$card" :edit="$edit" class="flex">
                                <a @if ($card['href'] !== null) href="{{ $card['href'] }}" @endif
                                    class="flex w-full items-center gap-16 rounded-22 border border-line bg-white p-24 text-body no-underline transition hover:border-outline hover:shadow-lift">
                                    <span {{ EditMarks::field($edit, $at.'.kind', 'choice') }} class="flex size-48 shrink-0 items-center justify-center rounded-chip bg-tint text-brand">
                                        <x-cms.icon :name="$card['icon']" class="size-22 shrink-0" />
                                    </span>
                                    <span class="min-w-0">
                                        <x-cms.text :value="$card['label'] ?? null" :path="$at.'.label'" :edit="$edit" as="span" class="block text-14" />
                                        {{-- The second line: the card's own words, or else the address or number of the company details. --}}
                                        @if ($edit !== null)
                                            <x-cms.text :value="$card['sublabel'] ?? null" :path="$at.'.sublabel'" :edit="$edit" as="span" class="block text-base font-bold break-words text-ink" />
                                        @endif
                                        @if ($card['value'] !== '' && ($edit === null || trim((string) ($card['sublabel'] ?? '')) === ''))
                                            <span class="block text-base font-bold break-words text-ink">{{ $card['value'] }}</span>
                                        @endif
                                    </span>
                                </a>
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
            @elseif ($beside === 'stats')
                <div class="min-w-0 flex-[1_1_420px]">
                    <div class="rounded-panel bg-deep p-36 text-on-dark-2 max-640:px-22 max-640:py-28">
                        <x-cms.text :value="$section['stats']['title'] ?? null" :path="$path.'.stats.title'" :edit="$edit" class="mb-24 text-eyebrow uppercase text-lilac" />
                        <x-cms.items :path="$path.'.stats.items'" :edit="$edit" as="dl" class="m-0 grid grid-cols-[repeat(auto-fit,minmax(min(100%,150px),1fr))] gap-24">
                            @foreach ($figures as $figure)
                                @php $at = $path.'.stats.items.'.$figure['id']; @endphp
                                <x-cms.item :item="$figure" :edit="$edit">
                                    <dt class="text-small"><x-cms.text :value="$figure['label'] ?? null" :path="$at.'.label'" :edit="$edit" as="span" /></dt>
                                    <dd class="m-0 mt-4 font-heading text-40 leading-heading font-extrabold text-white"><x-cms.text :value="$figure['value'] ?? null" :path="$at.'.value'" :edit="$edit" as="span" /></dd>
                                </x-cms.item>
                            @endforeach
                        </x-cms.items>
                    </div>
                </div>
            @elseif ($beside === 'badges')
                <div class="min-w-0 flex-[1_1_420px]">
                    <ul {{ EditMarks::field($edit, $path.'.badges', 'references') }} class="m-0 grid list-none grid-cols-3 gap-14 p-0">
                        @foreach ($badges as $certificate)
                            <li class="flex aspect-square items-center justify-center rounded-20 bg-white p-14">
                                <x-cms.picture :picture="$certificate['badge']" sizes="(min-width: 1064px) 170px, 30vw" priority class="block size-full object-contain" />
                            </li>
                        @endforeach
                    </ul>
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
