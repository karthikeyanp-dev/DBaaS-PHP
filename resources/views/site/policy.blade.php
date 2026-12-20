{{--
    A policy of the website (App\Cms\Draw::page), as mockup 09-Policy-GDPR draws it: its title with the breadcrumb, its
    dates, owner and version and the PDF to download; then the text in parts, beside "On this page" and the other
    policies. Below 1001 px "On this page" is hidden and the other policies come after the text (docs/decisions.md,
    "Design"). The words around it are those of wording.policy. Changing a policy in place comes in Phase 5.

    $page: the policy as App\Cms\PageData gives it. $shared: see App\Cms\Draw. $edit: null for visitors.
--}}
@use('App\Cms\PolicyParts')
@use('App\Support\UkDay')
@php
    $words = is_array($shared['wording']['policy'] ?? null) ? $shared['wording']['policy'] : [];
    $text = PolicyParts::of($page['body'] ?? []);
    $date = fn (mixed $value): string => is_string($value) && $value !== '' ? UkDay::spoken($value) : '';
    $details = array_filter([
        [$words['effective'] ?? '', $date($page['effectiveDate'] ?? null)],
        [$words['nextReview'] ?? '', $date($page['nextReview'] ?? null)],
        [$words['owner'] ?? '', trim((string) ($page['owner'] ?? ''))],
        [$words['version'] ?? '', trim((string) ($page['version'] ?? ''))],
    ], fn (array $detail): bool => trim((string) $detail[0]) !== '' && $detail[1] !== '');
    $pdf = is_array($page['pdf'] ?? null) ? $page['pdf'] : null;
    $download = trim((string) ($words['download'] ?? ''));
    $others = array_values(array_filter(
        is_array($shared['menu']['policyLinks'] ?? null) ? $shared['menu']['policyLinks'] : [],
        fn (array $link): bool => ! ($link['here'] ?? false),
    ));
    $related = array_values(array_filter(
        is_array($page['relatedDocuments'] ?? null) ? $page['relatedDocuments'] : [],
        fn (mixed $document): bool => is_array($document) && is_array($document['file'] ?? null) && trim((string) ($document['label'] ?? '')) !== '',
    ));
    $contents = trim((string) ($words['contents'] ?? ''));
    $othersHeading = trim((string) ($words['otherPolicies'] ?? ''));
    $relatedHeading = trim((string) ($words['relatedDocuments'] ?? ''));
@endphp
<x-site.layout :shared="$shared" :edit="$edit" :title="$shared['head']['title'] ?? ''" :description="$shared['head']['description'] ?? ''">
    <section aria-labelledby="page-heading" class="bg-tint">
        <div class="mx-auto max-w-page px-24 py-56">
            <x-site.breadcrumb :shared="$shared" />
            @if (trim((string) ($page['eyebrow'] ?? '')) !== '')
                <p class="mb-14 text-eyebrow text-brand uppercase">{{ $page['eyebrow'] }}</p>
            @endif
            <h1 id="page-heading" class="mb-28 text-h1-doc font-extrabold tracking-display">{{ $page['title'] ?? '' }}</h1>
            @if ($details !== [] || ($pdf !== null && $download !== ''))
                <div class="flex flex-wrap items-end justify-between gap-24">
                    @if ($details !== [])
                        <dl class="flex flex-wrap gap-x-40 gap-y-16">
                            @foreach ($details as [$label, $value])
                                <div>
                                    <dt class="text-14 text-muted">{{ $label }}</dt>
                                    <dd class="mt-2 font-semibold text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($pdf !== null && $download !== '')
                        <a href="{{ $pdf['url'] }}" class="inline-flex items-center gap-10 rounded-full border border-outline bg-white px-22 py-13 font-semibold text-deep no-underline transition hover:bg-tint hover:text-deep">
                            <x-cms.icon name="download" class="size-18 shrink-0" />{{ $download }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <div class="bg-white">
        <div class="mx-auto flex max-w-page flex-wrap items-start gap-56 px-24 pt-56 pb-104 max-640:pb-64">
            @if (($text['parts'] !== [] && $contents !== '') || ($others !== [] && $othersHeading !== ''))
                <aside class="flex flex-[1_1_100%] flex-col gap-28 max-1000:order-last 1000:sticky 1000:top-100 1000:max-h-[calc(100vh-120px)] 1000:flex-[0_0_300px] 1000:overflow-y-auto">
                    @if ($text['parts'] !== [] && $contents !== '')
                        <nav aria-labelledby="policy-contents" class="max-1000:hidden">
                            <p id="policy-contents" class="mb-10 text-eyebrow text-muted uppercase">{{ $contents }}</p>
                            <ol class="flex flex-col gap-2">
                                @foreach ($text['parts'] as $part)
                                    <li>
                                        <a href="#{{ $part['anchor'] }}" class="block rounded-10 px-12 py-8 text-small text-body no-underline hover:bg-tint hover:text-brand">{{ trim($part['number'].' '.$part['title']) }}</a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif
                    @if ($others !== [] && $othersHeading !== '')
                        <nav aria-labelledby="policy-others" @class(['border-t border-line pt-24' => $text['parts'] !== [] && $contents !== '', 'max-1000:border-0 max-1000:pt-0'])>
                            <p id="policy-others" class="mb-10 text-eyebrow text-muted uppercase">{{ $othersHeading }}</p>
                            <ul class="flex flex-col gap-8">
                                @foreach ($others as $link)
                                    <li><x-site.menu-link :item="$link" class="text-small text-brand no-underline hover:text-link-hover" /></li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif
                </aside>
            @endif

            <article class="min-w-0 max-w-780 flex-[1_1_560px]">
                @if ($text['intro'] !== [])
                    <x-cms.rich-text :blocks="$text['intro']" class="pb-32" />
                @endif
                @foreach ($text['parts'] as $part)
                    <section aria-labelledby="{{ $part['anchor'] }}" class="border-t border-line py-32">
                        <h2 id="{{ $part['anchor'] }}" class="mb-14 text-24 font-bold">
                            @if ($part['number'] !== '')
                                <span class="text-brand">{{ $part['number'] }}</span>
                            @endif
                            {{ $part['title'] }}
                        </h2>
                        <x-cms.rich-text :blocks="$part['blocks']" />
                    </section>
                @endforeach
                @if ($related !== [] && $relatedHeading !== '')
                    <section aria-labelledby="policy-related" class="border-t border-line py-32">
                        <h2 id="policy-related" class="mb-14 text-24 font-bold">{{ $relatedHeading }}</h2>
                        <ul class="flex flex-col gap-10">
                            @foreach ($related as $document)
                                <li>
                                    <a href="{{ $document['file']['url'] }}" class="inline-flex items-center gap-10 font-semibold text-brand no-underline hover:text-link-hover">
                                        <x-cms.icon name="download" class="size-18 shrink-0" />{{ $document['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </article>
        </div>
    </div>
</x-site.layout>
