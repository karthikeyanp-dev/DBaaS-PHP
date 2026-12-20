{{--
    The search page at /search (App\Http\Controllers\Site\SearchController), with the header and footer. It works without
    JavaScript: the form sends ?q= to this page. It is hidden from search engines and never kept in the page cache. No
    mockup shows it (docs/decisions.md, "Pages, addresses and SEO"): it is the top of an inner page, as mockup 02-About
    draws it, then the results as a list. Its words are those of wording.search.

    $shared: see App\Cms\Draw. $search: ['query' => what was typed, 'tooShort' => bool, 'results' => list of
    ['address', 'title', 'excerpt'] or null when nothing was searched for].
--}}
@php
    $wording = is_array($shared['wording']['search'] ?? null) ? $shared['wording']['search'] : [];
    $word = fn (string $key): string => trim((string) ($wording[$key] ?? ''));
    $query = $search['query'];
    $results = $search['results'];
    $fill = fn (string $text, int $count = 0): string => strtr($text, ['{query}' => $query, '{count}' => (string) $count, '{min}' => (string) \App\Cms\Search::FEWEST_LETTERS]);
    $prefix = trim((string) ($shared['wording']['forms']['messages']['errorPrefix'] ?? ''));
@endphp
<x-site.layout :shared="$shared" :title="$shared['head']['title'] ?? ''" :description="$shared['head']['description'] ?? ''" noindex>
    <section aria-labelledby="page-heading" class="bg-tint">
        <div class="mx-auto max-w-page px-24 pt-96 pb-64 max-640:pt-64 max-640:pb-48">
            <h1 id="page-heading" class="mb-28 max-w-720 text-h1 font-extrabold tracking-display">{{ $word('heading') }}</h1>
            {{-- The message stays under the field: beside the button from 641 px, above it on phones. --}}
            <form role="search" action="/search" method="get" class="grid max-w-720 gap-x-12 gap-y-6 640:grid-cols-[minmax(0,1fr)_auto]">
                <label for="search-query" class="text-small font-semibold text-ink">{{ $word('fieldLabel') }}</label>
                <input id="search-query" type="search" name="q" maxlength="{{ \App\Cms\Search::LONGEST_QUERY }}" autocomplete="off"
                    @if ($query !== '') value="{{ $query }}" @endif
                    @class(['form-field 640:col-start-1', 'border-error' => $search['tooShort']])
                    @if ($search['tooShort']) aria-invalid="true" aria-describedby="search-problem" @endif>
                @if ($search['tooShort'])
                    <p id="search-problem" class="m-0 text-14 font-medium text-error 640:col-start-1">
                        @if ($prefix !== '')<span class="sr-only">{{ $prefix }} </span>@endif{{ $fill($word('tooShort')) }}
                    </p>
                @endif
                <button type="submit" class="inline-flex cursor-pointer items-center gap-10 self-start justify-self-start rounded-full border-0 bg-brand px-28 py-15 text-base font-semibold text-white transition hover:bg-brand-hover max-640:mt-6 640:col-start-2 640:row-start-2">
                    <x-cms.icon name="search" class="size-18 shrink-0" />{{ $word('buttonLabel') }}
                </button>
            </form>
        </div>
    </section>

    @if ($results !== null)
        <section aria-labelledby="results-heading">
            <div class="mx-auto max-w-page px-24 pt-56 pb-104 max-640:pt-40 max-640:pb-64">
                <h2 id="results-heading" class="mb-8 text-24 leading-snug font-bold tracking-heading">
                    @if ($results === [])
                        {{ $fill($word('noResults')) }}
                    @elseif (count($results) === 1)
                        {{ $fill($word('resultsOne'), 1) }}
                    @else
                        {{ $fill($word('resultsMany'), count($results)) }}
                    @endif
                </h2>
                @if ($results === [])
                    @if ($word('noResultsHint') !== '')
                        <p class="max-w-620">{{ $word('noResultsHint') }}</p>
                    @endif
                @else
                    <ol class="m-0 max-w-860 list-none divide-y divide-line p-0">
                        @foreach ($results as $result)
                            <li class="py-24">
                                <h3 class="m-0 mb-6 text-20 leading-snug font-bold">
                                    <a href="{{ $result['address'] }}" class="text-ink no-underline hover:text-brand hover:underline">{{ $result['title'] }}</a>
                                </h3>
                                @if ($result['excerpt'] !== '')
                                    <p class="m-0 max-w-720 text-small text-body">{{ $result['excerpt'] }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    @endif
</x-site.layout>
