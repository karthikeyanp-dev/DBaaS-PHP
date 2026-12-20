{{--
    The cookie notice and its settings window (docs/decisions.md, "Cookies, search and headers"; no mockup: made from
    the existing colours and buttons). Every page carries it hidden, the same for every visitor, so that it can be kept
    in the page cache; the small script after it shows it before the first paint when the visitor has to choose. It
    sits over the bottom of the page, so nothing moves. "Accept all" and "Reject all" look exactly alike.

    The script also takes "Accept all" and "Reject all" until resources/js/cookies.ts has started, which then adds the
    settings window and the footer link. Without JavaScript there is no notice: nothing optional can load then.

    <x-site.cookie-notice :notice="App\Cms\CookieNotice::of($site)" />  (null: no notice, nothing optional)
--}}
@props(['notice'])
@if ($notice !== null)
    @php($button = 'inline-flex cursor-pointer items-center justify-center rounded-full border-0 bg-brand px-24 py-12 text-small font-semibold text-white transition hover:bg-brand-hover')
    <section id="cookie-notice" aria-labelledby="cookie-notice-heading" data-kinds="{{ implode(' ', array_column($notice['kinds'], 'key')) }}" hidden
        class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white shadow-lift">
        <div class="mx-auto flex max-w-page flex-wrap items-center gap-x-40 gap-y-16 px-24 py-20 max-640:py-16">
            <div class="min-w-0 flex-[1_1_440px]">
                <h2 id="cookie-notice-heading" class="m-0 mb-4 text-lead font-bold text-ink">{{ $notice['heading'] }}</h2>
                <p class="m-0 text-small">
                    {{ $notice['body'] }}
                    @if ($notice['policy'] !== null)
                        <a href="{{ $notice['policy']['href'] }}" @if ($notice['policy']['newTab']) target="_blank" rel="noopener" @endif class="text-brand underline hover:text-link-hover">{{ $notice['policy']['label'] }}</a>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-10">
                <button type="button" data-cookies="accept" class="{{ $button }}">{{ $notice['acceptLabel'] }}</button>
                <button type="button" data-cookies="reject" class="{{ $button }}">{{ $notice['rejectLabel'] }}</button>
                <button type="button" data-cookies="choose" class="cursor-pointer border-0 bg-transparent px-8 py-12 text-small font-semibold text-brand underline hover:text-link-hover">{{ $notice['settingsLabel'] }}</button>
            </div>
        </div>
    </section>
    <script>
        (function () {
            var n = document.getElementById('cookie-notice');
            var m = /(?:^|; )cookie_consent=v1((?:\.[a-z]+:[01])+)(?:;|$)/.exec(document.cookie);
            if (!m || n.dataset.kinds.split(' ').some(function (k) { return m[1].indexOf('.' + k + ':') < 0; })) n.hidden = false;
            n.addEventListener('click', function (e) {
                var b = e.target.closest('[data-cookies]');
                if (!b || n.dataset.ready) return;
                if (b.dataset.cookies === 'choose') { n.dataset.asked = '1'; return; }
                var v = b.dataset.cookies === 'accept' ? 1 : 0;
                document.cookie = 'cookie_consent=v1.analytics:' + v + '.functional:' + v + '; Path=/; Max-Age=15724800; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
                n.hidden = true;
            });
        })();
    </script>

    <dialog id="cookie-choices" aria-labelledby="cookie-choices-heading"
        class="m-auto max-h-[calc(100dvh-32px)] w-[calc(100%-32px)] max-w-640 overflow-y-auto rounded-card border-0 bg-white p-0 text-body shadow-lift backdrop:bg-deep/60">
        <form method="dialog" class="relative flex flex-col gap-20 p-32 max-640:p-24">
            <h2 id="cookie-choices-heading" class="m-0 pr-48 text-24 leading-snug font-bold tracking-heading text-ink">{{ $notice['choicesHeading'] }}</h2>
            <button type="button" data-cookies-close class="absolute top-20 right-20 flex size-44 cursor-pointer items-center justify-center rounded-full border-0 bg-transparent text-ink hover:bg-tint max-640:top-14 max-640:right-14">
                <x-cms.icon name="close" class="size-22 shrink-0" />
                <span class="sr-only">{{ $notice['closeLabel'] }}</span>
            </button>
            @if ($notice['choicesBody'] !== '')
                <p class="m-0 text-small">{{ $notice['choicesBody'] }}</p>
            @endif
            <ul class="m-0 list-none divide-y divide-line border-y border-line p-0">
                <li class="flex items-start justify-between gap-16 py-16">
                    <div>
                        <h3 class="m-0 text-base font-semibold text-ink">{{ $notice['necessary']['name'] }}</h3>
                        <p class="m-0 text-14">{{ $notice['necessary']['description'] }}</p>
                    </div>
                    @if ($notice['alwaysOnLabel'] !== '')
                        <span class="shrink-0 text-14 font-semibold text-brand">{{ $notice['alwaysOnLabel'] }}</span>
                    @endif
                </li>
                @foreach ($notice['kinds'] as $kind)
                    <li class="py-16">
                        <label class="flex cursor-pointer items-start gap-12">
                            <input type="checkbox" name="{{ $kind['key'] }}" value="1" aria-describedby="cookie-choices-{{ $kind['key'] }}" class="m-0 mt-4 size-18 shrink-0 accent-brand">
                            <span class="text-base font-semibold text-ink">{{ $kind['name'] }}</span>
                        </label>
                        <p id="cookie-choices-{{ $kind['key'] }}" class="m-0 mt-4 pl-30 text-14">{{ $kind['description'] }}</p>
                    </li>
                @endforeach
            </ul>
            <div>
                <button type="submit" class="{{ $button }}">{{ $notice['saveLabel'] }}</button>
            </div>
        </form>
    </dialog>
@endif
