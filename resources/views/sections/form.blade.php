{{--
    One of the four forms (sections/Form.php), drawn from its description (App\Cms\FormFields):
    - contact and quote: the form in a framed panel, as mockup 08-Contact, with the steps, the company details and a
      picture beside it when the section says so;
    - certificate request: the heading and a note on the left, the form on a tinted panel, as mockup 07-Accreditations;
    - CV: the heading and the form in one framed box, as mockup 06-Careers.
    The form is sent to the page that shows it (App\Http\Controllers\Site\FormController). With JavaScript,
    resources/js/forms.ts checks it first, sends it without leaving the page and shows the answer; without it, the page
    comes back with $shared['form'] (App\Forms\FormAnswer::state()): the answers put back, what is wrong, or the words
    that thank the visitor. Both show the summary of problems and the success box drawn here.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $shared: see App\Cms\Draw.
    $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@use('App\Cms\FormFields')
@use('App\Forms\FormEmails')
@use('App\Forms\FormFile')
@php
    $type = in_array($section['formType'] ?? null, FormFields::TYPES, true) ? $section['formType'] : 'contact';
    $shared ??= [];
    $wording = is_array($shared['wording'] ?? null) ? $shared['wording'] : [];
    $words = is_array($wording['forms'] ?? null) ? $wording['forms'] : [];
    $links = is_array($words['consentLinks'] ?? null) ? $words['consentLinks'] : [];
    $sources = $shared['formSources'] ?? ['services' => [], 'certificates' => []];
    $vacancies = array_map(fn (array $vacancy): array => ['key' => (string) $vacancy['key'], 'title' => (string) ($vacancy['title'] ?? '')], $shared['vacancies'] ?? []);
    $fields = FormFields::of($type, (string) ($section['consentLabel'] ?? ''), $wording, $sources['services'], $sources['certificates'], $vacancies);
    $tick = array_values(array_filter($fields, fn (array $field): bool => $field['kind'] === 'tick'))[0] ?? null;
    $fields = array_values(array_filter($fields, fn (array $field): bool => $field['kind'] !== 'tick'));
    $hasFile = array_filter($fields, fn (array $field): bool => $field['kind'] === 'file') !== [];

    // Consecutive fields that may stand next to each other share a grid; the others take a line of their own.
    $rows = [];
    foreach ($fields as $field) {
        $last = array_key_last($rows);
        if (($field['half'] ?? false) && $last !== null && $rows[$last]['half']) {
            $rows[$last]['fields'][] = $field;
        } else {
            $rows[] = ['half' => $field['half'] ?? false, 'fields' => [$field]];
        }
    }

    $policy = function (mixed $document, mixed $label): ?array {
        $label = is_string($label) ? trim($label) : '';
        $href = is_array($document) && is_string($document['href'] ?? null) ? $document['href'] : null;

        return $label !== '' && $href !== null ? ['label' => $label, 'href' => $href] : null;
    };
    $privacy = $policy($links['privacyPolicy'] ?? null, $links['privacyLabel'] ?? null);
    $gdpr = $policy($links['gdprPolicy'] ?? null, $links['gdprLabel'] ?? null);
    $joiner = trim((string) ($links['joiner'] ?? ''));

    $site = is_array($shared['site'] ?? null) ? $shared['site'] : [];
    $beside = in_array($type, ['contact', 'quote'], true) && ($section['beside'] ?? false) === true;
    $steps = $beside ? EditMarks::shown($section['steps'] ?? [], $edit) : [];
    $labels = is_array($words['companyDetails'] ?? null) ? $words['companyDetails'] : [];
    $details = array_filter([
        [(string) ($labels['registeredCompany'] ?? ''), trim((string) ($site['legalName'] ?? '')) !== '' ? $site['legalName'] : (string) ($site['companyName'] ?? '')],
        [(string) ($labels['registrationNumber'] ?? ''), (string) ($site['companyNumber'] ?? '')],
        [(string) ($labels['registeredOffice'] ?? ''), (string) ($site['addressLine'] ?? '')],
    ], fn (array $row): bool => trim($row[0]) !== '' && trim($row[1]) !== '');
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');

    // What the form sent without JavaScript came to; visitors only.
    $state = $edit === null && is_array($shared['form'] ?? null) ? $shared['form'] : null;
    $problems = is_array($state['problems'] ?? null) ? $state['problems'] : [];
    $reason = is_string($state['reason'] ?? null) ? $state['reason'] : null;
    $values = is_array($state['values'] ?? null) ? $state['values'] : [];
    $done = ($state['done'] ?? false) === true;
    $messages = is_array($words['messages'] ?? null) ? $words['messages'] : [];
    $formId = 'f-'.$type;
    $confirmation = is_array($wording['emails']['confirmation'] ?? null) ? $wording['emails']['confirmation'] : [];
    $own = trim((string) ($section['successMessage'] ?? ''));
    $success = strtr($own !== '' ? $own : trim((string) ($confirmation[FormEmails::NAMES[$type].'Body'] ?? '')), ['{company}' => (string) ($site['companyName'] ?? '')]);
    // How to reach the company when the form cannot be sent.
    $ways = array_values(array_filter([
        trim((string) ($site['phone'] ?? '')) !== '' && trim((string) ($site['phoneLink'] ?? '')) !== '' ? ['href' => $site['phoneLink'], 'words' => $site['phone']] : null,
        trim((string) ($site['email'] ?? '')) !== '' ? ['href' => 'mailto:'.$site['email'], 'words' => $site['email']] : null,
    ]));
    $turnstile = $edit === null && is_string($shared['turnstileKey'] ?? null) ? $shared['turnstileKey'] : null;
    // What the browser's check needs of each field and the words of its messages. The server checks it all again.
    $rules = [
        'fields' => array_map(fn (array $field): array => array_filter([
            'name' => $field['name'],
            'kind' => $field['kind'],
            'label' => $field['label'],
            'required' => $field['required'],
            'type' => $field['type'] ?? null,
            'max' => $field['max'] ?? null,
            'several' => $field['several'] ?? null,
            'requiredWith' => $field['requiredWith'] ?? null,
        ], fn (mixed $value): bool => $value !== null), [...$fields, ...($tick !== null ? [$tick] : [])]),
        'messages' => array_map(fn (mixed $words): string => is_string($words) ? $words : '', $messages),
        'fileBytes' => FormFile::MAX_BYTES,
        'fileMegabytes' => FormFile::MAX_MEGABYTES,
    ];
    $linkTo = function (string $name) use ($formId): string {
        return '#'.$formId.'-'.$name;
    };
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'form') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    aria-labelledby="{{ $headingId }}"
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div @class([
        'mx-auto max-w-page px-24 max-640:py-64',
        'py-88' => in_array($type, ['contact', 'quote'], true),
        'py-104' => ! in_array($type, ['contact', 'quote'], true),
    ])>
        <div @class([
            'flex flex-wrap items-start gap-48' => in_array($type, ['contact', 'quote'], true),
            'flex flex-wrap gap-56' => $type === 'certificate-request',
            'flex flex-wrap gap-48 rounded-32 border border-line p-56 max-640:px-22 max-640:py-32' => $type === 'cv',
        ])>
            @if (! in_array($type, ['contact', 'quote'], true))
                <div @class(['min-w-0', 'flex-[1_1_340px]' => $type === 'certificate-request', 'flex-[1_1_360px]' => $type === 'cv'])>
                    @include('sections.parts.form-heading', ['large' => true])
                    @if ($edit !== null || trim((string) ($section['note'] ?? '')) !== '')
                        <p class="m-0 mt-24 flex items-center gap-10 font-semibold text-deep">
                            <x-cms.icon name="clock" class="size-20 shrink-0 text-brand" />
                            <x-cms.text :value="$section['note'] ?? null" :path="$path.'.note'" :edit="$edit" as="span" />
                        </p>
                    @endif
                </div>
            @endif

            <form method="post" id="{{ $formId }}" data-form="{{ $type }}" @if ($hasFile) enctype="multipart/form-data" @endif
                @if ($edit === null) action="{{ ($shared['current'] ?? '/') }}#{{ $formId }}" @endif
                @class([
                    'flex min-w-0 flex-col gap-18',
                    'rounded-panel border border-line p-44 max-640:px-22 max-640:py-32' => in_array($type, ['contact', 'quote'], true),
                    // The mockups' bases leave out padding and border (content-box): 600 + 2 × 44 + 2, and 560 + 2 × 40.
                    'flex-[1.6_1_690px]' => $beside,
                    'flex-1' => in_array($type, ['contact', 'quote'], true) && ! $beside,
                    'flex-[1.5_1_640px] rounded-panel p-40 max-640:px-22 max-640:py-32' => $type === 'certificate-request',
                    'bg-tint' => $type === 'certificate-request' && $background === 'white',
                    'bg-white' => $type === 'certificate-request' && $background !== 'white',
                    'flex-[1.3_1_480px]' => $type === 'cv',
                ])>
                @if (in_array($type, ['contact', 'quote'], true))
                    @include('sections.parts.form-heading', ['large' => false])
                @endif

                {{-- After sending: the words that thank the visitor take the place of the fields. --}}
                <div id="{{ $formId }}-done" data-form-done role="status" tabindex="-1" @if ($done) autofocus @else hidden @endif
                    class="flex items-start gap-16 rounded-card bg-tint-2 p-24 text-ink outline-none">
                    <span class="flex size-36 shrink-0 items-center justify-center rounded-full bg-brand text-white">
                        <x-cms.icon name="check" class="size-20" />
                    </span>
                    <p class="m-0 min-w-0 self-center whitespace-pre-line">{{ $success }}</p>
                </div>

                <div data-form-body class="flex min-w-0 flex-col gap-18" @if ($done) hidden @endif>
                {{-- What is wrong, each problem leading to its field, or why the form was not sent. --}}
                <div id="{{ $formId }}-problems" data-form-summary tabindex="-1" role="group" aria-labelledby="{{ $formId }}-problems-heading"
                    @if ($problems === [] && $reason === null) hidden @else autofocus @endif
                    class="scroll-mt-10 rounded-chip border border-error bg-white p-20 text-small outline-none">
                    <p id="{{ $formId }}-problems-heading" class="m-0 font-heading text-lead font-bold text-ink">{{ $messages['summaryHeading'] ?? '' }}</p>
                    <div data-form-reason @if ($reason === null) hidden @endif>
                        <p class="m-0 mt-6 text-error" data-form-reason-words>{{ $reason !== null ? ($messages[$reason] ?? '') : '' }}</p>
                        @if ($ways !== [])
                            <ul class="m-0 mt-8 flex list-none flex-wrap gap-x-20 gap-y-4 p-0">
                                @foreach ($ways as $way)
                                    <li class="min-w-0"><a href="{{ $way['href'] }}" class="font-semibold text-brand underline hover:text-link-hover">{{ $way['words'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <ul data-form-list class="m-0 mt-6 flex list-none flex-col gap-4 p-0" @if ($problems === []) hidden @endif>
                        @foreach ($problems as $name => $problem)
                            <li><a href="{{ $linkTo((string) $name) }}" class="text-error underline">{{ $problem }}</a></li>
                        @endforeach
                    </ul>
                </div>

                @foreach ($rows as $row)
                    @if ($row['half'])
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,240px),1fr))] gap-16">
                            @foreach ($row['fields'] as $field)
                                @include('sections.parts.form-field', ['field' => $field, 'form' => $type, 'words' => $words, 'problems' => $problems, 'values' => $values])
                            @endforeach
                        </div>
                    @else
                        @include('sections.parts.form-field', ['field' => $row['fields'][0], 'form' => $type, 'words' => $words, 'problems' => $problems, 'values' => $values])
                    @endif
                @endforeach

                {{-- A trap for programs that fill in every field. Visitors never see it. --}}
                <div class="sr-only">
                    <label for="f-{{ $type }}-website">{{ $words['honeypotLabel'] ?? '' }}</label>
                    <input type="text" id="f-{{ $type }}-website" name="website" tabindex="-1" autocomplete="off">
                </div>

                @if ($tick !== null || ($edit !== null && $type !== 'cv'))
                    @php($tickName = $tick['name'] ?? 'consent')
                    @php($tickProblem = is_string($problems[$tickName] ?? null) ? $problems[$tickName] : null)
                    <div data-field="{{ $tickName }}" class="flex flex-col gap-6">
                    <label class="flex items-start gap-10 text-14">
                        <input type="checkbox" id="{{ $formId }}-{{ $tickName }}" name="{{ $tickName }}" value="1" required aria-required="true"
                            @checked(($values[$tickName] ?? false) === true)
                            @if ($tickProblem !== null) aria-invalid="true" aria-describedby="{{ $formId }}-{{ $tickName }}-error" @endif
                            class="m-0 mt-2 size-18 shrink-0 accent-brand">
                        <span>
                            {{-- The editor shows the section's own words, which may be empty; visitors get those or the shared ones. --}}
                            @if ($edit !== null)
                                <x-cms.text :value="$section['consentLabel'] ?? null" :path="$path.'.consentLabel'" :edit="$edit" as="span" />
                            @else
                                {{ $tick['label'] ?? '' }}
                            @endif
                            @if ($type !== 'certificate-request' && ($privacy !== null || $gdpr !== null))
                                @if ($privacy !== null)<a href="{{ $privacy['href'] }}" class="text-brand underline hover:text-link-hover">{{ $privacy['label'] }}</a>@endif
                                @if ($privacy !== null && $gdpr !== null) {{ $joiner }} @endif
                                @if ($gdpr !== null)<a href="{{ $gdpr['href'] }}" class="text-brand underline hover:text-link-hover">{{ $gdpr['label'] }}</a>@endif.
                            @endif
                        </span>
                    </label>
                    @if ($tickProblem !== null)
                        <p id="{{ $formId }}-{{ $tickName }}-error" data-problem class="m-0 text-14 font-medium text-error"><span class="sr-only">{{ $messages['errorPrefix'] ?? '' }} </span>{{ $tickProblem }}</p>
                    @endif
                    </div>
                @endif

                @if (in_array($type, ['cv', 'certificate-request'], true) && $privacy !== null && trim((string) ($links['privacyNote'] ?? '')) !== '')
                    <p class="m-0 text-14">{{ $links['privacyNote'] }} <a href="{{ $privacy['href'] }}" class="text-brand underline hover:text-link-hover">{{ $privacy['label'] }}</a>.</p>
                @endif

                @if ($turnstile !== null)
                    {{-- Cloudflare's check is drawn here once the visitor starts on the form (resources/js/forms.ts). --}}
                    <div data-turnstile="{{ $turnstile }}" class="empty:hidden"></div>
                    <noscript>
                        <div class="rounded-chip border border-line bg-white p-20 text-small">
                            <p class="m-0">{{ $messages['noScript'] ?? '' }}</p>
                            @if ($ways !== [])
                                <ul class="m-0 mt-8 flex list-none flex-wrap gap-x-20 gap-y-4 p-0">
                                    @foreach ($ways as $way)
                                        <li class="min-w-0"><a href="{{ $way['href'] }}" class="font-semibold text-brand underline hover:text-link-hover">{{ $way['words'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </noscript>
                @endif

                <div>
                    <button type="submit" data-form-button class="inline-flex cursor-pointer items-center gap-10 rounded-full border-0 bg-brand px-28 py-15 text-base font-semibold text-white transition hover:bg-brand-hover aria-disabled:cursor-progress aria-disabled:bg-brand-hover">
                        <x-cms.text :value="$section['submitLabel'] ?? null" :path="$path.'.submitLabel'" :edit="$edit" as="span" data-form-button-words />
                        @if (in_array($type, ['contact', 'quote'], true))
                            <x-cms.icon name="arrow-right" class="size-18 shrink-0" />
                        @endif
                    </button>
                    <span role="status" class="sr-only" data-form-status></span>
                </div>
                </div>
                @if ($edit === null)
                    <script type="application/json" data-form-rules>@json($rules)</script>
                @endif
            </form>

            @if ($beside)
                <aside class="flex min-w-0 flex-[1_1_340px] flex-col gap-16">
                    @if ($steps !== [] || $edit !== null)
                        <div class="rounded-panel bg-deep p-32 text-on-dark-2">
                            <x-cms.text :value="$section['stepsTitle'] ?? null" :path="$path.'.stepsTitle'" :edit="$edit" as="h2" class="mb-18 text-20 font-bold text-white" />
                            <x-cms.items :path="$path.'.steps'" :edit="$edit" as="ol" class="m-0 flex list-none flex-col gap-16 p-0">
                                @foreach ($steps as $step)
                                    @php($at = $path.'.steps.'.$step['id'])
                                    <x-cms.item :item="$step" :edit="$edit" as="li" class="flex gap-14">
                                        <span class="flex size-30 shrink-0 items-center justify-center rounded-full bg-brand text-14 font-bold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                                        <span class="text-small">
                                            <x-cms.text :value="$step['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="strong" class="text-white" />
                                            <x-cms.text :value="$step['text'] ?? null" :path="$at.'.text'" :edit="$edit" as="span" />
                                        </span>
                                    </x-cms.item>
                                @endforeach
                            </x-cms.items>
                        </div>
                    @endif

                    @if (($details !== [] && trim((string) ($section['detailsTitle'] ?? '')) !== '') || $edit !== null)
                        <div class="rounded-panel bg-tint p-32">
                            <x-cms.text :value="$section['detailsTitle'] ?? null" :path="$path.'.detailsTitle'" :edit="$edit" as="h2" class="mb-16 text-20 font-bold" />
                            <dl class="m-0 flex flex-col gap-14 text-small">
                                @foreach ($details as [$label, $value])
                                    <div>
                                        <dt class="text-muted">{{ $label }}</dt>
                                        <dd class="m-0 mt-2 font-semibold text-ink">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif

                    @if (is_array($section['map'] ?? null) || $edit !== null)
                        <div {{ EditMarks::field($edit, $path.'.map', 'picture') }} class="aspect-video w-full overflow-hidden rounded-panel bg-slot">
                            <x-cms.picture :picture="$section['map'] ?? null" sizes="(min-width: 1064px) 440px, calc(100vw - 48px)" class="size-full object-cover" />
                        </div>
                    @endif
                </aside>
            @endif
        </div>
    </div>
</section>
