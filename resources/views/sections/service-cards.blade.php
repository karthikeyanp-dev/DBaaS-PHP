{{--
    Service cards (sections/ServiceCards.php): the services chosen, each as a card that leads to its page, with the
    title, summary, icon and logo of the service itself. "With an icon" is the catalogue of mockup 03-IT-Services,
    "With a logo" the cloud platforms of mockup 01-Home, "Small" the related services of mockup 05-Service-Detail.
    A service that is not live is left out. With no words for the link, only the title leads to the page. The small
    cards show the name of the service, the others its longer card title (docs/decisions.md, "Design").

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $style = $section['style'] ?? 'card';
    $linkLabel = trim((string) ($section['linkLabel'] ?? ''));
    $services = array_values(array_filter(
        is_array($section['services'] ?? null) ? $section['services'] : [],
        fn (mixed $service): bool => is_array($service) && is_string($service['href'] ?? null),
    ));
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
    $grid = match ($style) {
        'logo' => 'grid-cols-[repeat(auto-fit,minmax(min(100%,260px),1fr))] gap-20',
        'related' => 'grid-cols-[repeat(auto-fit,minmax(min(100%,320px),1fr))] gap-16',
        default => 'grid-cols-[repeat(auto-fit,minmax(min(100%,270px),1fr))] gap-20',
    };
    $hover = 'transition hover:border-outline hover:shadow-lift';
@endphp
@if ($services !== [] || $edit !== null)
    <section
        {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'serviceCards') }}
        @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
        @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
        @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
    >
        <div @class(['mx-auto max-w-page px-24 max-640:py-64', 'py-96' => $style === 'related', 'py-104' => $style !== 'related'])>
            @if ($style === 'related')
                {{-- Smaller, as mockup 05: the heading at 30 px; a small label and an introduction only when there are any. --}}
                <div class="mb-28">
                    <x-cms.text :value="$section['intro']['eyebrow'] ?? null" :path="$path.'.intro.eyebrow'" :edit="$edit"
                        class="mb-14 text-eyebrow uppercase text-brand" />
                    <x-cms.text :value="$section['intro']['heading'] ?? null" :path="$path.'.intro.heading'" :edit="$edit" as="h2" :id="$headingId"
                        class="m-0 text-30 font-extrabold" />
                    <x-cms.text :value="$section['intro']['intro'] ?? null" :path="$path.'.intro.intro'" :edit="$edit" kind="paragraph"
                        class="mt-14 max-w-720" />
                </div>
            @else
                <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-48" />
            @endif

            <ul {{ EditMarks::field($edit, $path.'.services', 'references') }} class="m-0 grid list-none p-0 {{ $grid }}">
                @foreach ($services as $service)
                    @php($title = $style !== 'related' && trim((string) ($service['cardTitle'] ?? '')) !== '' ? $service['cardTitle'] : ($service['title'] ?? ''))
                    <li class="flex">
                        @if ($style === 'related')
                            <a href="{{ $service['href'] }}" class="flex w-full items-center gap-16 rounded-20 border border-line bg-white p-24 text-body no-underline {{ $hover }}">
                                @if (($service['icon'] ?? '') !== '')
                                    <span class="flex size-44 shrink-0 items-center justify-center rounded-chip bg-tint text-brand">
                                        <x-cms.icon :name="$service['icon']" class="size-20 shrink-0" />
                                    </span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="mb-4 block font-heading text-lead leading-snug font-bold text-ink">{{ $title }}</span>
                                    @if (($service['cardSummary'] ?? '') !== '')
                                        <span class="block text-small">{{ $service['cardSummary'] }}</span>
                                    @endif
                                </span>
                                <x-cms.icon name="arrow-right" class="size-20 shrink-0 text-brand" />
                            </a>
                        @else
                            @php($whole = $linkLabel !== '')
                            <{{ $whole ? 'a' : 'div' }}
                                @if ($whole) href="{{ $service['href'] }}" @endif
                                @class([
                                    'flex w-full flex-col rounded-card border border-line bg-white p-28 text-body no-underline',
                                    'gap-16' => $style === 'logo',
                                    'gap-14' => $style !== 'logo',
                                    $hover => $whole,
                                ])
                            >
                                @if ($style === 'logo' && is_array($service['logo'] ?? null))
                                    <x-cms.picture :picture="[...$service['logo'], 'alt' => '']" sizes="56px" class="block size-56 object-contain" />
                                @elseif ($style !== 'logo' && ($service['icon'] ?? '') !== '')
                                    <span class="flex size-48 shrink-0 items-center justify-center rounded-chip bg-tint text-brand">
                                        <x-cms.icon :name="$service['icon']" class="size-22 shrink-0" />
                                    </span>
                                @endif
                                <h3 @class(['m-0 font-bold text-ink', 'text-20' => $style === 'logo', 'text-19' => $style !== 'logo'])>
                                    @if ($whole)
                                        {{ $title }}
                                    @else
                                        <a href="{{ $service['href'] }}" class="text-ink no-underline hover:text-brand">{{ $title }}</a>
                                    @endif
                                </h3>
                                @if (($service['cardSummary'] ?? '') !== '')
                                    <p class="m-0 text-small">{{ $service['cardSummary'] }}</p>
                                @endif
                                @if ($whole)
                                    <span class="mt-auto flex items-center gap-8 font-semibold text-brand">
                                        {{ $linkLabel }}
                                        <x-cms.icon name="arrow-right" class="size-18 shrink-0" />
                                    </span>
                                @endif
                            </{{ $whole ? 'a' : 'div' }}>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
