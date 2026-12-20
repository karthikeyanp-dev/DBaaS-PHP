{{--
    One or two lists of services (sections/ServiceLists.php), as mockup 01-Home draws "Sixteen services, one partner":
    a framed panel per list with its title, text and a tile per live service, with its name, that leads to its page. A list without a
    live service is left out.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $live = fn (mixed $services): array => array_values(array_filter(
        is_array($services) ? $services : [],
        fn (mixed $service): bool => is_array($service) && is_string($service['href'] ?? null),
    ));
    $lists = array_values(array_filter(
        EditMarks::shown($section['lists'] ?? [], $edit),
        fn (array $list): bool => $edit !== null || $live($list['services'] ?? null) !== [],
    ));
    $background = $section['background'] ?? 'tint';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
@if ($lists !== [])
    <section
        {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'serviceLists') }}
        @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
        @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
        @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
    >
        <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
            <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-40" />

            <x-cms.items :path="$path.'.lists'" :edit="$edit" class="flex flex-wrap gap-20">
                @foreach ($lists as $list)
                    @php($at = $path.'.lists.'.$list['id'])
                    <x-cms.item :item="$list" :edit="$edit" @class([
                        'min-w-0 flex-[1_1_460px] rounded-panel border border-line p-32 max-640:px-22 max-640:py-32',
                        'bg-white' => $background !== 'white',
                    ])>
                        <x-cms.text :value="$list['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" class="mb-6 text-24 font-extrabold" />
                        <x-cms.text :value="$list['description'] ?? null" :path="$at.'.description'" :edit="$edit" kind="paragraph" class="mb-20 text-small" />
                        <ul {{ EditMarks::field($edit, $at.'.services', 'references') }}
                            class="m-0 grid list-none grid-cols-[repeat(auto-fit,minmax(min(100%,230px),1fr))] gap-10 p-0">
                            @foreach ($live($list['services'] ?? null) as $service)
                                <li class="flex">
                                    <a href="{{ $service['href'] }}"
                                        class="group flex w-full items-center justify-between gap-16 rounded-chip border border-tint-2 bg-tile py-12 pr-12 pl-18 text-16 font-semibold text-ink no-underline transition hover:border-brand hover:bg-white hover:text-brand">
                                        {{ $service['title'] ?? '' }}
                                        <span class="flex size-32 shrink-0 items-center justify-center rounded-full border border-line bg-white text-brand transition group-hover:border-brand group-hover:bg-brand group-hover:text-white">
                                            <x-cms.icon name="arrow-right" class="size-16 shrink-0" />
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <x-cms.link-button :link="is_array($list['link'] ?? null) ? [...$list['link'], 'style' => 'text'] : ['style' => 'text']"
                            :path="$at.'.link'" :edit="$edit" class="mt-20" />
                    </x-cms.item>
                @endforeach
            </x-cms.items>
        </div>
    </section>
@endif
