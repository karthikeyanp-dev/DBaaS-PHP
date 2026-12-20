{{--
    The bottom of every page, as mockup 01-Home draws it: the company with its contacts and social media, the footer
    columns, the badges and government frameworks, then the copyright line and the policy links. Column headings are h2
    (docs/decisions.md, "Accessibility"). What is not filled in is left out.

    <x-site.footer :shared="$shared" />
--}}
@props(['shared'])
@php
    $site = is_array($shared['site'] ?? null) ? $shared['site'] : [];
    $menu = is_array($shared['menu'] ?? null) ? $shared['menu'] : [];
    $spoken = is_array($shared['spoken'] ?? null) ? $shared['spoken'] : [];
    $certificates = array_filter(is_array($menu['footerCertificates'] ?? null) ? $menu['footerCertificates'] : [], fn ($certificate) => is_array($certificate['badge'] ?? null));
    $frameworks = array_filter(is_array($menu['footerFrameworks'] ?? null) ? $menu['footerFrameworks'] : [], fn ($logo) => is_array($logo['image'] ?? null));
    $email = trim((string) ($site['email'] ?? ''));
    $phone = trim((string) ($site['phone'] ?? ''));
    $policies = is_array($menu['policyLinks'] ?? null) ? $menu['policyLinks'] : [];
    $copyright = trim((string) ($menu['copyrightText'] ?? ''));
    // The link to change the cookie choice, beside the policies; resources/js/cookies.ts shows it.
    $cookies = \App\Cms\CookieNotice::of($site);
@endphp
<footer class="bg-deep text-on-dark-2">
    <div class="mx-auto max-w-page px-24 pt-72 pb-32">
        <div class="flex flex-wrap gap-x-40 gap-y-48">
            <div class="flex min-w-0 flex-[1.4_1_280px] flex-col gap-18">
                @if (is_array($site['logoOnDark'] ?? null))
                    <x-cms.picture :picture="$site['logoOnDark']" sizes="151px" class="block h-23 w-auto self-start" />
                @else
                    <p class="font-heading text-22 font-bold text-white">{{ $site['companyName'] ?? '' }}</p>
                @endif
                @if (trim((string) ($site['footerText'] ?? '')) !== '')
                    <p class="max-w-340 text-small">{{ $site['footerText'] }}</p>
                @endif
                <div class="flex flex-col gap-10 text-small">
                    @if (($site['addressLine'] ?? '') !== '')
                        <p class="flex items-start gap-10"><x-cms.icon name="map-pin" class="mt-3 size-18 shrink-0" />{{ $site['addressLine'] }}</p>
                    @endif
                    @if ($phone !== '' && trim((string) ($site['phoneLink'] ?? '')) !== '')
                        <a href="{{ $site['phoneLink'] }}" class="flex items-center gap-10 self-start text-on-dark-2 no-underline hover:text-white">
                            <x-cms.icon name="phone" class="size-18 shrink-0" />{{ $phone }}
                        </a>
                    @endif
                    @if ($email !== '')
                        <a href="mailto:{{ $email }}" class="flex items-center gap-10 self-start text-on-dark-2 no-underline hover:text-white">
                            <x-cms.icon name="mail" class="size-18 shrink-0" />{{ $email }}
                        </a>
                    @endif
                </div>
                @if (($site['social'] ?? []) !== [])
                    <ul class="flex flex-wrap gap-8">
                        @foreach ($site['social'] as $social)
                            <li>
                                <a href="{{ $social['address'] }}" class="block rounded-full border border-deep-line px-14 py-7 text-14 text-on-dark no-underline hover:text-white">{{ $social['name'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @foreach (is_array($menu['footerColumns'] ?? null) ? $menu['footerColumns'] : [] as $column)
                <nav aria-labelledby="footer-{{ $column['id'] }}" class="min-w-0 flex-[1_1_170px]">
                    <h2 id="footer-{{ $column['id'] }}" class="mb-16 text-14 font-bold tracking-caps text-white uppercase">{{ $column['heading'] ?? '' }}</h2>
                    <ul class="flex flex-col gap-10 text-small">
                        @foreach ($column['links'] as $link)
                            <li><x-site.menu-link :item="$link" class="text-on-dark-2 no-underline hover:text-white" /></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>

        @if ($certificates !== [] || $frameworks !== [])
            <div class="mt-48 flex flex-wrap items-center justify-between gap-20 border-t border-deep-line pt-28">
                @if ($certificates !== [])
                    <ul aria-label="{{ $spoken['certificates'] ?? '' }}" class="flex flex-wrap gap-10">
                        @foreach ($certificates as $certificate)
                            <li><x-cms.picture :picture="$certificate['badge']" sizes="56px" class="block size-56 rounded-12 bg-white object-contain p-4" /></li>
                        @endforeach
                    </ul>
                @endif
                @if ($frameworks !== [])
                    <ul aria-label="{{ $spoken['frameworks'] ?? '' }}" class="flex flex-wrap items-center gap-20">
                        @foreach ($frameworks as $logo)
                            <li><x-cms.picture :picture="$logo['image']" sizes="132px" class="block h-40 w-auto object-contain" /></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if ($copyright !== '' || $policies !== [] || $cookies !== null)
            <div class="mt-28 flex flex-wrap justify-between gap-16 border-t border-deep-line pt-24 text-14">
                <p>{{ $copyright }}</p>
                @if ($policies !== [] || $cookies !== null)
                    <nav aria-label="{{ $spoken['policies'] ?? '' }}">
                        <ul class="flex flex-wrap gap-x-18 gap-y-8">
                            @foreach ($policies as $link)
                                <li><x-site.menu-link :item="$link" class="text-on-dark-2 no-underline hover:text-white" /></li>
                            @endforeach
                            @if ($cookies !== null)
                                <li hidden data-cookie-settings>
                                    <button type="button" class="cursor-pointer border-0 bg-transparent p-0 text-14 text-on-dark-2 hover:text-white">{{ $cookies['footerLabel'] }}</button>
                                </li>
                            @endif
                        </ul>
                    </nav>
                @endif
            </div>
        @endif
    </div>
</footer>
