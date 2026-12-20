{{--
    Certificate cards (sections/CertificationGrid.php), as mockup 07-Accreditations draws "Our certifications": the badge,
    the name, what it covers, a short text and a link that jumps to the request form on the page. The link also ticks
    the certificate in that form (resources/js/site.ts); without scripts it only jumps. A certificate that is not live is
    left out.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@use('App\Cms\FormFields')
@php
    $certificates = array_values(array_filter(is_array($section['certificates'] ?? null) ? $section['certificates'] : [], is_array(...)));
    $label = trim((string) ($section['requestLabel'] ?? ''));
    $anchor = trim((string) ($section['requestAnchor'] ?? ''));
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
@if ($certificates !== [] || $edit !== null)
    <section
        {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'certificationGrid') }}
        @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
        @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
        @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
    >
        <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
            <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-48" />

            <ul {{ EditMarks::field($edit, $path.'.certificates', 'references') }}
                class="m-0 grid list-none grid-cols-[repeat(auto-fit,minmax(min(100%,280px),1fr))] gap-20 p-0">
                @foreach ($certificates as $certificate)
                    @php($titleId = 'c-'.($section['id'] ?? '').'-'.$certificate['id'])
                    <li class="flex flex-col gap-14 rounded-card border border-line bg-white p-28 transition hover:border-outline hover:shadow-lift">
                        @if (is_array($certificate['badge'] ?? null))
                            <x-cms.picture :picture="$certificate['badge']" sizes="88px" class="block size-88 object-contain" />
                        @endif
                        <div>
                            <p id="{{ $titleId }}" class="mb-2 text-14 font-bold text-brand">{{ $certificate['title'] ?? '' }}</p>
                            @if (($certificate['subtitle'] ?? '') !== '')
                                <h3 class="m-0 text-20 font-bold">{{ $certificate['subtitle'] }}</h3>
                            @endif
                        </div>
                        @if (($certificate['summary'] ?? '') !== '')
                            <p class="m-0 text-small">{{ $certificate['summary'] }}</p>
                        @endif
                        @if ($label !== '' && $anchor !== '')
                            <a href="#{{ $anchor }}" data-choose-certificate="{{ FormFields::certificateName((string) ($certificate['title'] ?? ''), $certificate['subtitle'] ?? null) }}" aria-describedby="{{ $titleId }}"
                                class="mt-auto flex items-center gap-8 font-semibold text-brand no-underline hover:text-link-hover">
                                {{ $label }}
                                <x-cms.icon name="arrow-right" class="size-18 shrink-0" />
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
