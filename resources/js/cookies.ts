// The cookie notice and its settings window (resources/views/components/site/cookie-notice.blade.php;
// docs/site-behaviour.md, "Header, footer and cookies").
//
// The one cookie the website sets is cookie_consent, such as v1.analytics:1.functional:0: the choice and nothing about
// the person, for 182 days. A small script in the page decides before the first paint whether the notice shows, and
// takes "Accept all" and "Reject all" until this one has started. This one adds the settings window, the footer link,
// and tells what comes later (statistics, a chat) what was chosen: read consent() first, and listen for
// "cookie-consent" on the document.

export type Kind = 'analytics' | 'functional';
export type Choices = Record<Kind, boolean>;

const KINDS: Kind[] = ['analytics', 'functional'];
const HALF_A_YEAR = 182 * 24 * 60 * 60;
const PATTERN = /(?:^|; )cookie_consent=v1((?:\.[a-z]+:[01])+)(?:;|$)/;

/** The kinds the notice offers: those with a name. */
function offered(): Kind[] {
    const notice = document.getElementById('cookie-notice');
    const kinds = (notice?.dataset['kinds'] ?? '').split(' ');

    return KINDS.filter((kind) => kinds.includes(kind));
}

/**
 * What the visitor chose, or null when they have to be asked: they have not chosen, the value cannot be read, or a kind
 * was added since. A kind that is not offered any more is off, whatever they chose.
 */
export function readChoices(cookies: string, kinds: readonly Kind[]): Choices | null {
    const chosen = PATTERN.exec(cookies)?.[1];
    if (chosen === undefined || kinds.some((kind) => !chosen.includes(`.${kind}:`))) return null;

    const isOn = (kind: Kind): boolean => kinds.includes(kind) && chosen.includes(`.${kind}:1`);

    return { analytics: isOn('analytics'), functional: isOn('functional') };
}

/** What the visitor chose; everything off until they have. Without a notice, nothing optional is ever on. */
export function consent(): Choices {
    const kinds = offered();

    return (kinds.length > 0 ? readChoices(document.cookie, kinds) : null) ?? { analytics: false, functional: false };
}

function write(choices: Choices): void {
    const value = KINDS.map((kind) => `.${kind}:${choices[kind] ? 1 : 0}`).join('');
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `cookie_consent=v1${value}; Path=/; Max-Age=${HALF_A_YEAR}; SameSite=Lax${secure}`;
}

const all = (isOn: boolean): Choices => ({ analytics: isOn, functional: isOn });

export function startCookies(): void {
    const notice = document.getElementById('cookie-notice');
    const dialog = document.getElementById('cookie-choices');
    if (notice === null || !(dialog instanceof HTMLDialogElement)) return;

    // From now on the buttons are answered here, not by the small script in the page.
    notice.dataset['ready'] = '1';
    const kinds = offered();

    const save = (choices: Choices): void => {
        const before = readChoices(document.cookie, kinds);
        write(choices);
        notice.hidden = true;
        if (dialog.open) dialog.close();

        // What was switched on before and is off now may already be running: only a new page stops it.
        if (before !== null && kinds.some((kind) => before[kind] && !choices[kind])) {
            location.reload();

            return;
        }
        document.dispatchEvent(new CustomEvent<Choices>('cookie-consent', { detail: consent() }));
    };

    const open = (): void => {
        const now = consent();
        for (const kind of kinds) {
            const box = dialog.querySelector<HTMLInputElement>(`input[name="${kind}"]`);
            if (box !== null) box.checked = now[kind];
        }
        dialog.showModal();
    };

    notice.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-cookies]') : null;
        const answer = button?.dataset['cookies'];
        if (answer === 'accept' || answer === 'reject') save(all(answer === 'accept'));
        if (answer === 'choose') open();
    });

    dialog.querySelector('form')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const choices = all(false);
        for (const kind of kinds) {
            choices[kind] = dialog.querySelector<HTMLInputElement>(`input[name="${kind}"]`)?.checked === true;
        }
        save(choices);
    });
    dialog.querySelector('[data-cookies-close]')?.addEventListener('click', () => dialog.close());

    // The footer link needs this script, so it shows only now.
    for (const item of document.querySelectorAll<HTMLElement>('[data-cookie-settings]')) {
        item.hidden = false;
        item.querySelector('button')?.addEventListener('click', open);
    }

    // "Choose cookies" pressed before this script had started.
    if (notice.dataset['asked'] === '1') open();
}
