{{--
    Logos of clients, then the partners as pills (sections/LogoGrid.php), as mockup 01-Home draws "Trusted across the
    public and private sector": a tile per client logo, two in a row at 640 px and below; a partner with a logo shows
    it in its pill, one without shows its name. A logo's name is its description. A client without a picture is left
    out, and so is the section when nothing is left.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $entries = fn (mixed $logos): array => array_values(array_filter(is_array($logos) ? $logos : [], is_array(...)));
    $clients = array_values(array_filter($entries($section['clients'] ?? null), fn (array $logo): bool => is_array($logo['image'] ?? null)));
    $partners = $entries($section['partners'] ?? null);
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
@if ($clients !== [] || $partners !== [] || $edit !== null)
    <section
        {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'logoGrid') }}
        @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
        @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
        @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
    >
        <div class="mx-auto max-w-page px-24 py-96 max-640:py-64">
            <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-36" />

            @if ($clients !== [] || $edit !== null)
                <ul {{ EditMarks::field($edit, $path.'.clients', 'references') }}
                    class="m-0 grid list-none grid-cols-[repeat(auto-fit,minmax(min(100%,200px),1fr))] gap-14 p-0 max-640:grid-cols-2">
                    @foreach ($clients as $logo)
                        <li class="flex h-96 items-center justify-center rounded-tile border border-line bg-white px-20 py-16">
                            <x-cms.picture :picture="[...$logo['image'], 'alt' => (string) ($logo['title'] ?? '')]" sizes="200px" class="block max-h-52 max-w-full object-contain" />
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($partners !== [] || $edit !== null)
                <div class="mt-32 flex flex-wrap items-center gap-x-16 gap-y-12">
                    <x-cms.text :value="$section['partnersLabel'] ?? null" :path="$path.'.partnersLabel'" :edit="$edit" as="span"
                        class="mr-8 text-small font-semibold text-deep" />
                    <ul {{ EditMarks::field($edit, $path.'.partners', 'references') }} class="m-0 flex list-none flex-wrap items-center gap-x-16 gap-y-12 p-0">
                        @foreach ($partners as $logo)
                            @if (is_array($logo['image'] ?? null))
                                <li class="inline-flex items-center rounded-full border border-line bg-white px-18 py-6">
                                    <x-cms.picture :picture="[...$logo['image'], 'alt' => (string) ($logo['title'] ?? '')]" sizes="120px" class="block h-26 w-auto" />
                                </li>
                            @else
                                <li class="rounded-full border border-line px-16 py-8 text-small font-medium text-ink">{{ $logo['title'] ?? '' }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>
@endif
