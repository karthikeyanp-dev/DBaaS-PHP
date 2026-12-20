{{--
    Panels with logos, badges or a ticked list (sections/TrustPanels.php), as mockup 07-Accreditations draws its
    frameworks and vendor accreditations: the first panel dark purple, the next white, side by side when there is room.
    On dark purple a badge stands on a small white card, so a dark badge can be seen; logos are expected in their
    version for dark backgrounds. Logos and badges without a picture are left out.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $panels = EditMarks::shown($section['panels'] ?? [], $edit);
    $pictured = fn (mixed $entries, string $field): array => array_values(array_filter(
        is_array($entries) ? $entries : [],
        fn (mixed $entry): bool => is_array($entry) && is_array($entry[$field] ?? null),
    ));
    $background = $section['background'] ?? 'white';
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'trustPanels') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <x-cms.items :path="$path.'.panels'" :edit="$edit" class="mx-auto flex max-w-page flex-wrap gap-24 px-24 py-96 max-640:py-64">
        @foreach ($panels as $panel)
            @php
                $dark = $loop->index % 2 === 0;
                $at = $path.'.panels.'.$panel['id'];
                $logos = $pictured($panel['logos'] ?? null, 'image');
                $badges = $pictured($panel['certificates'] ?? null, 'badge');
                $points = EditMarks::shown($panel['items'] ?? [], $edit);
            @endphp
            <x-cms.item :item="$panel" :edit="$edit" @class([
                'min-w-0 rounded-panel p-40 max-640:px-22 max-640:py-32',
                'flex-[1_1_520px] bg-deep text-on-dark-2' => $dark,
                'flex-[1_1_400px] border border-line bg-white' => ! $dark && $background === 'white',
                'flex-[1_1_400px] bg-white' => ! $dark && $background !== 'white',
            ])>
                <x-cms.text :value="$panel['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h2"
                    @class(['mb-8 text-26 font-extrabold', 'text-white' => $dark]) />
                <x-cms.text :value="$panel['intro'] ?? null" :path="$at.'.intro'" :edit="$edit" kind="paragraph"
                    @class(['text-small', 'mb-28' => $dark, 'mb-22' => ! $dark]) />

                @if ($logos !== [] || $badges !== [] || $edit !== null)
                    <div class="flex flex-wrap items-center gap-24">
                        @if ($logos !== [] || $edit !== null)
                            <ul {{ EditMarks::field($edit, $at.'.logos', 'references') }} class="m-0 flex list-none flex-wrap items-center gap-24 p-0">
                                @foreach ($logos as $logo)
                                    <li><x-cms.picture :picture="[...$logo['image'], 'alt' => (string) ($logo['title'] ?? '')]" sizes="180px" class="block h-50 w-auto object-contain" /></li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($badges !== [] || $edit !== null)
                            <ul {{ EditMarks::field($edit, $at.'.certificates', 'references') }} class="m-0 flex list-none flex-wrap items-center gap-24 p-0">
                                @foreach ($badges as $certificate)
                                    <li @class(['flex rounded-10 bg-white px-8 py-6' => $dark])>
                                        <x-cms.picture :picture="$certificate['badge']" sizes="120px" class="block h-48 w-auto object-contain" />
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                @if ($points !== [] || ($edit !== null && ! $dark))
                    <x-cms.items :path="$at.'.items'" :edit="$edit" as="ul" @class(['m-0 flex list-none flex-col gap-10 p-0', 'mt-24' => $logos !== [] || $badges !== []])>
                        @foreach ($points as $point)
                            <x-cms.item :item="$point" :edit="$edit" as="li" @class(['flex items-center gap-12 font-semibold', 'text-white' => $dark, 'text-ink' => ! $dark])>
                                <x-cms.icon name="check" @class(['size-20 shrink-0', 'text-lilac' => $dark, 'text-brand' => ! $dark]) />
                                <x-cms.text :value="$point['text'] ?? null" :path="$at.'.items.'.$point['id'].'.text'" :edit="$edit" as="span" />
                            </x-cms.item>
                        @endforeach
                    </x-cms.items>
                @endif
            </x-cms.item>
        @endforeach
    </x-cms.items>
</section>
