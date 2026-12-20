{{--
    Two large panels of services (sections/ServicePortfolio.php), as mockup 01-Home draws its "Service portfolio": the
    first panel white, the second dark purple, side by side when there is room. A point linked to a live service is a
    link to its page; the editor draws it without the link, so its words can be clicked.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $engines = EditMarks::shown($section['engines'] ?? [], $edit);
    $background = $section['background'] ?? 'tint';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'servicePortfolio') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
        <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-48" />

        <x-cms.items :path="$path.'.engines'" :edit="$edit" class="flex flex-wrap gap-20">
            @foreach ($engines as $engine)
                @php
                    $dark = $loop->index % 2 === 1;
                    $at = $path.'.engines.'.$engine['id'];
                    $points = EditMarks::shown($engine['items'] ?? [], $edit);
                @endphp
                <x-cms.item :item="$engine" :edit="$edit" @class([
                    'min-w-0 flex-[1_1_460px] rounded-panel border p-40 max-640:px-22 max-640:py-32',
                    'border-deep-line bg-deep' => $dark,
                    'border-line bg-white' => ! $dark,
                ])>
                    @if ($edit !== null || ($engine['icon'] ?? '') !== '')
                        <span {{ EditMarks::field($edit, $at.'.icon', 'icon') }} @class([
                            'mb-18 flex size-48 items-center justify-center rounded-chip',
                            'bg-deep-card text-lilac' => $dark,
                            'bg-tint text-brand' => ! $dark,
                        ])>
                            <x-cms.icon :name="$engine['icon'] ?? null" class="size-22 shrink-0" />
                        </span>
                    @endif
                    <x-cms.text :value="$engine['eyebrow'] ?? null" :path="$at.'.eyebrow'" :edit="$edit"
                        @class(['mb-6 text-eyebrow uppercase', 'text-lilac' => $dark, 'text-brand' => ! $dark]) />
                    <x-cms.text :value="$engine['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3"
                        @class(['mb-20 text-26 font-extrabold', 'text-white' => $dark]) />
                    <x-cms.text :value="$engine['text'] ?? null" :path="$at.'.text'" :edit="$edit" kind="paragraph"
                        @class(['mb-20 text-small', 'text-on-dark-2' => $dark]) />

                    <x-cms.items :path="$at.'.items'" :edit="$edit" as="ul" class="m-0 list-none p-0">
                        @foreach ($points as $point)
                            @php
                                $here = $at.'.items.'.$point['id'];
                                $href = $edit === null && is_array($point['service'] ?? null) ? ($point['service']['href'] ?? null) : null;
                            @endphp
                            <x-cms.item :item="$point" :edit="$edit" as="li" @class([
                                'relative flex gap-16 border-t py-18',
                                'border-deep-line' => $dark,
                                'border-line' => ! $dark,
                                'group' => $href !== null,
                            ])>
                                @if ($edit !== null || ($point['icon'] ?? '') !== '')
                                    <span {{ EditMarks::field($edit, $here.'.icon', 'icon') }} @class([
                                        'flex size-44 shrink-0 items-center justify-center rounded-chip',
                                        'bg-deep-card text-lilac' => $dark,
                                        'bg-tint text-brand' => ! $dark,
                                    ])>
                                        <x-cms.icon :name="$point['icon'] ?? null" class="size-20 shrink-0" />
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <h4 @class(['mb-4 text-base font-bold', 'text-white' => $dark, 'text-ink' => ! $dark])>
                                        @if ($href !== null)
                                            <a href="{{ $href }}" @class([
                                                'no-underline after:absolute after:inset-0',
                                                'text-white group-hover:text-lilac' => $dark,
                                                'text-ink group-hover:text-brand' => ! $dark,
                                            ])>{{ $point['title'] ?? '' }}</a>
                                        @else
                                            <x-cms.text :value="$point['title'] ?? null" :path="$here.'.title'" :edit="$edit" as="span" />
                                        @endif
                                    </h4>
                                    <x-cms.text :value="$point['text'] ?? null" :path="$here.'.text'" :edit="$edit" kind="paragraph"
                                        @class(['m-0 text-small', 'text-on-dark-2' => $dark]) />
                                    @if ($edit !== null)
                                        <span {{ EditMarks::field($edit, $here.'.service', 'reference') }}></span>
                                    @endif
                                </div>
                            </x-cms.item>
                        @endforeach
                    </x-cms.items>

                    <x-cms.link-button :link="is_array($engine['link'] ?? null) ? [...$engine['link'], 'style' => 'text'] : ['style' => 'text']"
                        :path="$at.'.link'" :edit="$edit" :dark="$dark" class="mt-12" />
                </x-cms.item>
            @endforeach
        </x-cms.items>
    </div>
</section>
