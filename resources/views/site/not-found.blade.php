{{--
    The finished "Page not found" page (App\Cms\Draw::notFound), with the header and footer, sent with status 404 and
    never kept in the page cache (docs/decisions.md, "Pages, addresses and SEO"). Its words and buttons are those of
    site.notFound. No mockup shows it: it is the top of an inner page, as mockup 02-About draws it.

    $shared: see App\Cms\Draw.
--}}
@php
    $notFound = is_array($shared['site']['notFound'] ?? null) ? $shared['site']['notFound'] : [];
    $buttons = array_values(array_filter(is_array($notFound['buttons'] ?? null) ? $notFound['buttons'] : [], is_array(...)));
@endphp
<x-site.layout :shared="$shared" :title="$shared['head']['title'] ?? ''" :description="$shared['head']['description'] ?? ''">
    <section aria-labelledby="page-heading" class="bg-tint">
        <div class="mx-auto max-w-page px-24 pt-96 pb-104 max-640:py-64">
            <h1 id="page-heading" class="mb-22 max-w-720 text-h1 font-extrabold tracking-display">{{ $notFound['heading'] ?? '' }}</h1>
            @if (trim((string) ($notFound['text'] ?? '')) !== '')
                <p class="max-w-620 text-lead">{{ $notFound['text'] }}</p>
            @endif
            @if ($buttons !== [])
                <div class="mt-36 flex flex-wrap gap-12">
                    @foreach ($buttons as $button)
                        <x-cms.link-button :link="$button['link'] ?? null" path="" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-site.layout>
