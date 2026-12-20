{{--
    The open jobs (sections/JobBoard.php), as mockup 06-Careers draws "Open positions": the number of open roles, a
    button per team, and each role as a <details> that opens without a script, with its summary, its points, the full
    description when there is one, and "Apply now", which jumps to the CV form and chooses the role there
    (resources/js/site.ts). The team buttons need the script, so they are hidden until it runs. Closed roles were left
    out when the page was read (App\Cms\PageData); a page with a job board is never kept in the page cache. The first
    role is open, as in the mockup; "Apply now" leads to ?role=<key>#<form>, which the script reads.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $shared: see App\Cms\Draw.
    $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@use('Illuminate\Support\Str')
@php
    $shared ??= [];
    $jobs = is_array($shared['wording']['jobs'] ?? null) ? $shared['wording']['jobs'] : [];
    $teams = is_array($jobs['departments'] ?? null) ? $jobs['departments'] : [];
    $teamName = fn (string $department): string => (string) ($teams[Str::camel($department)] ?? '');
    $vacancies = is_array($shared['vacancies'] ?? null) ? $shared['vacancies'] : [];
    $count = count($vacancies);
    $countWords = fn (int $count): string => str_replace('{count}', (string) $count, (string) ($count === 1 ? ($jobs['openRolesOne'] ?? '') : ($jobs['openRolesMany'] ?? '')));
    // The teams that have open roles, in the order of the list of teams.
    $used = array_map(fn (array $vacancy): string => (string) ($vacancy['department'] ?? ''), $vacancies);
    $departments = array_values(array_filter(
        array_map(fn (string $key): string => Str::kebab($key), array_keys($teams)),
        fn (string $department): bool => in_array($department, $used, true) && $teamName($department) !== '',
    ));
    $allRoles = trim((string) ($section['allRolesLabel'] ?? ''));
    $apply = trim((string) ($section['applyAnchor'] ?? ''));
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'jobBoard') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
    data-job-board
>
    <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
        <div class="mb-32 flex flex-wrap items-end justify-between gap-24">
            <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="max-w-640" />
            @if ($count > 0)
                <p class="m-0 font-semibold text-deep" aria-live="polite" data-job-count
                    data-one="{{ $jobs['openRolesOne'] ?? '' }}" data-many="{{ $jobs['openRolesMany'] ?? '' }}">{{ $countWords($count) }}</p>
            @endif
        </div>

        @if ($count === 0)
            <x-cms.text :value="$section['emptyText'] ?? null" :path="$path.'.emptyText'" :edit="$edit" kind="paragraph" class="m-0 max-w-720" />
        @else
            @if (count($departments) > 1 && $allRoles !== '')
                <div role="group" aria-label="{{ $jobs['filterLabel'] ?? '' }}" class="mb-28 flex flex-wrap gap-10" data-job-filters hidden>
                    @foreach (['', ...$departments] as $department)
                        <button type="button" data-team="{{ $department }}" aria-pressed="{{ $department === '' ? 'true' : 'false' }}"
                            class="cursor-pointer rounded-full border border-field-line bg-white px-20 py-11 text-small font-semibold text-ink aria-pressed:border-deep aria-pressed:bg-deep aria-pressed:text-white">
                            {{ $department === '' ? $allRoles : $teamName($department) }}
                        </button>
                    @endforeach
                </div>
            @endif

            <ul class="m-0 flex list-none flex-col gap-14 p-0">
                @foreach ($vacancies as $vacancy)
                    @php
                        $points = array_values(array_filter(
                            [...($vacancy['responsibilities'] ?? []), ...($vacancy['requirements'] ?? [])],
                            fn (mixed $point): bool => is_array($point) && trim((string) ($point['text'] ?? '')) !== '',
                        ));
                        $meta = array_values(array_filter([
                            $teamName((string) ($vacancy['department'] ?? '')),
                            trim((string) ($vacancy['location'] ?? '')),
                            trim((string) ($vacancy['type'] ?? '')),
                        ], fn (string $words): bool => $words !== ''));
                    @endphp
                    <li data-team="{{ $vacancy['department'] ?? '' }}">
                        <details class="group rounded-22 border border-line bg-white" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-24 gap-y-12 px-28 py-26 [&::-webkit-details-marker]:hidden">
                                <span class="min-w-0 flex-[1_1_320px]">
                                    <span id="job-{{ $vacancy['key'] }}" class="block font-heading text-20 font-bold text-ink">{{ $vacancy['title'] ?? '' }}</span>
                                    @if ($meta !== [])
                                        <span class="mt-8 flex flex-wrap gap-x-18 gap-y-6 text-small text-muted">
                                            @foreach ($meta as $words)
                                                <span>{{ $words }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                </span>
                                <span class="flex items-center gap-10 font-semibold text-brand">
                                    <span class="group-open:hidden">{{ $jobs['viewRole'] ?? '' }}</span>
                                    <span class="hidden group-open:inline">{{ $jobs['hideDetails'] ?? '' }}</span>
                                    <span class="flex size-36 items-center justify-center rounded-full bg-tint" aria-hidden="true">
                                        <x-cms.icon name="plus" class="size-18 group-open:hidden" />
                                        <x-cms.icon name="minus" class="hidden size-18 group-open:block" />
                                    </span>
                                </span>
                            </summary>
                            <div class="flex flex-wrap gap-x-40 gap-y-24 border-t border-tint-2 px-28 pt-24 pb-28">
                                <div class="min-w-0 flex-[1_1_380px]">
                                    @if (trim((string) ($vacancy['summary'] ?? '')) !== '')
                                        <p class="mb-14 text-16 whitespace-pre-line">{{ $vacancy['summary'] }}</p>
                                    @endif
                                    @if ($points !== [])
                                        <ul class="m-0 flex list-disc flex-col gap-6 pl-20 text-small">
                                            @foreach ($points as $point)
                                                <li>{{ $point['text'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if (is_array($vacancy['description'] ?? null) && $vacancy['description'] !== [] && trim((string) ($jobs['fullDescription'] ?? '')) !== '')
                                        <details class="mt-18">
                                            <summary class="cursor-pointer font-semibold text-brand">{{ $jobs['fullDescription'] }}</summary>
                                            <x-cms.rich-text :blocks="$vacancy['description']" class="mt-14 text-small" />
                                        </details>
                                    @endif
                                </div>
                                @if ($apply !== '' && trim((string) ($jobs['apply'] ?? '')) !== '')
                                    <div class="flex flex-[0_1_220px] flex-col gap-10">
                                        <a href="?role={{ rawurlencode((string) $vacancy['key']) }}#{{ $apply }}" data-choose-role="{{ $vacancy['key'] }}" aria-describedby="job-{{ $vacancy['key'] }}"
                                            class="rounded-full bg-brand px-22 py-14 text-center font-semibold text-white no-underline transition hover:bg-brand-hover hover:text-white">{{ $jobs['apply'] }}</a>
                                    </div>
                                @endif
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
