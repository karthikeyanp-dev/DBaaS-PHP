// The forms of the website in the browser (sections/form.blade.php). Without this script a form is sent the usual way
// and the page comes back with its answer. With it, the form is checked first by the same rules as on the server
// (App\Forms\FormCheck, from the same description, which the page carries as JSON), sent without leaving the page, and
// its answer shown in place: what was typed and the chosen file stay. The server checks everything again; this check
// only saves the visitor the wait.
//
// Cloudflare Turnstile is loaded only once somebody starts on a form, because it contacts another company, and shows
// itself only when it wants something to be clicked.

type Kind = 'line' | 'select' | 'message' | 'file' | 'choices' | 'tick';

type Field = {
    name: string;
    kind: Kind;
    label: string;
    required: boolean;
    type?: string;
    max?: number;
    several?: boolean;
    requiredWith?: { field: string; word: string };
};

type Rules = {
    fields: Field[];
    messages: Record<string, string>;
    fileBytes: number;
    fileMegabytes: number;
};

type Problems = Record<string, string>;
type Reason = 'spam' | 'rateLimit' | 'failed';
type Answer = { done: true } | { done: false; reason: Reason } | { done: false; problems: Problems };

const fileEndings = ['pdf', 'doc', 'docx'];

/** One line: control characters and line breaks become one space. */
const oneLine = (value: string): string => value.replace(/[\p{Cc}\u2028\u2029]+/gu, ' ').trim();

/** Several lines: each line break is one character, other control characters go. */
const severalLines = (value: string): string =>
    value
        .replace(/\r\n?/g, '\n')
        .replace(/[^\P{Cc}\n\t]/gu, '')
        .trim();

const isEmail = (value: string): boolean =>
    /^[^\s@,;:<>()[\]\\"]+@[^\s@,;:<>()[\]\\"]+\.[^\s@,;:<>()[\]\\".]{2,}$/u.test(value) && !/\.\.|^\.|\.@|@[.-]/.test(value);

const isPhone = (value: string): boolean => {
    const number = value.replace(/\s*(ext\.?|extension|x)\s*\d{1,6}$/i, '');
    const digits = number.replace(/\D/g, '').length;
    return /^\+?[\d\s().\-/]+$/.test(number) && digits >= 7 && digits <= 20;
};

/** Fills {field}, {max} and {min} in one pass. An empty message still counts: the label stands for it. */
const say = (rules: Rules, name: string, field: Field, max = 0): string => {
    const words = (rules.messages[name] ?? '').trim();
    if (words === '') return field.label;
    const values: Record<string, string> = { '{field}': field.label, '{max}': String(max), '{min}': '0' };
    return words.replace(/\{field\}|\{max\}|\{min\}/g, (found) => values[found] ?? found);
};

type Read = string | string[] | boolean | File | null;

const read = (field: Field, data: FormData): Read => {
    if (field.kind === 'file') {
        const file = data.get(field.name);
        // A browser sends an empty file without a name when none was chosen.
        return file instanceof File && (file.name !== '' || file.size > 0) ? file : null;
    }
    const name = field.kind === 'choices' && field.several ? `${field.name}[]` : field.name;
    const sent = data.getAll(name).filter((value): value is string => typeof value === 'string');
    if (field.kind === 'tick') return sent.some((value) => value !== '');
    if (field.kind === 'choices' && field.several) return [...new Set(sent.map(oneLine).filter((value) => value !== ''))];
    return field.kind === 'message' ? severalLines(sent[0] ?? '') : oneLine(sent[0] ?? '');
};

/** The problem of one field, or null. Choices are not checked against their list here: the server does that. */
const problemWith = (rules: Rules, field: Field, answers: Map<string, Read>): string | null => {
    const answer = answers.get(field.name) ?? null;
    if (answer === null || answer === '' || answer === false || (Array.isArray(answer) && answer.length === 0)) {
        const other = field.requiredWith;
        if (other) {
            const value = answers.get(other.field);
            if ((Array.isArray(value) ? value.join(' ') : String(value ?? '')).includes(other.word)) return say(rules, 'phoneForWhatsapp', field);
        }
        if (!field.required) return null;
        if (field.kind === 'tick') return say(rules, 'consent', field);
        if (field.kind === 'file') return say(rules, 'fileRequired', field);
        if (field.kind === 'select') return say(rules, 'choose', field);
        if (field.kind === 'choices') return say(rules, field.several ? 'chooseSeveral' : 'choose', field);
        return say(rules, 'required', field);
    }
    if (answer instanceof File) {
        if (answer.size > rules.fileBytes) return say(rules, 'fileSize', field, rules.fileMegabytes);
        const ending = answer.name.toLowerCase().split('.').pop() ?? '';
        return answer.size > 0 && answer.name.includes('.') && fileEndings.includes(ending) ? null : say(rules, 'fileType', field);
    }
    if (typeof answer !== 'string' || field.kind === 'select' || field.kind === 'choices') return null;

    // Counted as the server counts: by characters, not by the halves of an emoji.
    const max = field.max ?? 1000;
    if ([...answer].length > max) return say(rules, 'tooLong', field, max);
    if (field.kind === 'line' && field.type === 'email' && !isEmail(answer)) return say(rules, 'email', field);
    if (field.kind === 'line' && field.type === 'tel' && !isPhone(answer)) return say(rules, 'phone', field);
    return null;
};

const check = (rules: Rules, data: FormData): Problems => {
    const answers = new Map(rules.fields.map((field) => [field.name, read(field, data)]));
    const problems: Problems = {};
    for (const field of rules.fields) {
        const problem = problemWith(rules, field, answers);
        if (problem !== null) problems[field.name] = problem;
    }
    return problems;
};

// Turnstile ----------------------------------------------------------------------------------------------------------

type Turnstile = {
    render: (box: HTMLElement, options: Record<string, unknown>) => string | undefined;
    reset: (id: string) => void;
};

declare global {
    interface Window {
        turnstile?: Turnstile;
    }
}

let loading: Promise<Turnstile> | null = null;

const loadTurnstile = (): Promise<Turnstile> =>
    (loading ??= new Promise<Turnstile>((resolve, reject) => {
        const script = document.createElement('script');
        const fail = (): void => {
            // The next try loads it again.
            loading = null;
            script.remove();
            reject(new Error('Turnstile did not load.'));
        };
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.onload = () => (window.turnstile ? resolve(window.turnstile) : fail());
        script.onerror = fail;
        document.head.append(script);
    }));

/** The proof that a person sends the form: waited for when there is none yet, empty when there will be none. */
type SpamCheck = { token: () => Promise<string>; renew: () => void };

const startSpamCheck = (box: HTMLElement, sitekey: string): SpamCheck => {
    let turnstile: Turnstile | null = null;
    let id: string | undefined;
    let current = '';
    let failed = false;
    let waiting: ((token: string) => void)[] = [];
    const settle = (token: string): void => {
        current = token;
        failed = token === '';
        for (const each of waiting) each(token);
        waiting = [];
    };
    const start = async (): Promise<void> => {
        failed = false;
        try {
            turnstile = await loadTurnstile();
            id = turnstile.render(box, {
                sitekey,
                appearance: 'interaction-only',
                // It needs 300 px, which a small phone does not have inside a form.
                size: box.clientWidth < 300 ? 'compact' : 'flexible',
                theme: 'light',
                language: 'en',
                'response-field': false,
                callback: settle,
                'expired-callback': () => (current = ''),
                'error-callback': () => {
                    settle('');
                    return true;
                },
                'unsupported-callback': () => settle(''),
            });
            if (!id) settle('');
        } catch {
            settle('');
        }
    };
    const renew = (): void => {
        current = '';
        failed = false;
        if (turnstile && id) turnstile.reset(id);
        else void start();
    };
    void start();

    return {
        token: () => {
            if (current !== '') return Promise.resolve(current);
            if (failed) renew();
            return new Promise((resolve) => waiting.push(resolve));
        },
        renew,
    };
};

// One form -----------------------------------------------------------------------------------------------------------

const startForm = (form: HTMLFormElement, rules: Rules): void => {
    const formId = form.id;
    const body = form.querySelector<HTMLElement>('[data-form-body]');
    const done = form.querySelector<HTMLElement>('[data-form-done]');
    const summary = form.querySelector<HTMLElement>('[data-form-summary]');
    const button = form.querySelector<HTMLButtonElement>('[data-form-button]');
    const buttonWords = form.querySelector<HTMLElement>('[data-form-button-words]');
    const status = form.querySelector<HTMLElement>('[data-form-status]');
    const turnstileBox = form.querySelector<HTMLElement>('[data-turnstile]');
    if (!body || !done || !summary || !button) return;

    form.noValidate = true;
    const prefix = (rules.messages['errorPrefix'] ?? '').trim();
    const label = buttonWords?.textContent ?? '';
    let spamCheck: SpamCheck | null = null;
    let sending = false;

    // The problems shown at the fields, as the page drew them.
    const shown: Problems = {};
    for (const problem of form.querySelectorAll<HTMLElement>('[data-problem]')) {
        const name = problem.closest<HTMLElement>('[data-field]')?.dataset['field'];
        if (name) shown[name] = problem.textContent?.replace(prefix, '').trim() ?? '';
    }

    /** Shows or takes away the problem of one field, as form-field.blade.php draws it. */
    const showAt = (name: string, text: string | null): void => {
        const box = form.querySelector<HTMLElement>(`[data-field="${CSS.escape(name)}"]`);
        if (!box) return;
        const errorId = `${formId}-${name}-error`;
        box.querySelector(':scope > [data-problem]')?.remove();
        const isGroup = box instanceof HTMLFieldSetElement;
        const described = isGroup ? [box] : [...box.querySelectorAll<HTMLElement>('input, select, textarea')];
        for (const element of described) {
            const ids = (element.getAttribute('aria-describedby') ?? '').split(/\s+/).filter((id) => id !== '' && id !== errorId);
            if (text !== null) ids.push(errorId);
            if (ids.length > 0) element.setAttribute('aria-describedby', ids.join(' '));
            else element.removeAttribute('aria-describedby');
            if (!isGroup) {
                if (text !== null) element.setAttribute('aria-invalid', 'true');
                else element.removeAttribute('aria-invalid');
                if (element.classList.contains('form-field')) element.classList.toggle('border-error', text !== null);
            }
        }
        if (text === null) {
            delete shown[name];
            return;
        }
        const words = document.createElement('p');
        words.id = errorId;
        words.dataset['problem'] = '';
        words.className = isGroup ? 'm-0 mt-8 text-14 font-medium text-error' : 'm-0 text-14 font-medium text-error';
        const hidden = document.createElement('span');
        hidden.className = 'sr-only';
        hidden.textContent = `${prefix} `;
        words.append(hidden, text);
        box.append(words);
        shown[name] = text;
    };

    /** What went wrong, at the top of the form: each problem leads to its field, or why the form was not sent. */
    const fail = (problems: Problems, reason: Reason | null): void => {
        for (const field of rules.fields) showAt(field.name, problems[field.name] ?? null);

        const list = summary.querySelector<HTMLElement>('[data-form-list]');
        if (list) {
            list.replaceChildren(
                ...rules.fields
                    .filter((field) => problems[field.name] !== undefined)
                    .map((field) => {
                        const item = document.createElement('li');
                        const link = document.createElement('a');
                        link.href = `#${formId}-${field.name}`;
                        link.className = 'text-error underline';
                        link.textContent = problems[field.name] ?? '';
                        item.append(link);
                        return item;
                    }),
            );
            list.hidden = list.childElementCount === 0;
        }
        const why = summary.querySelector<HTMLElement>('[data-form-reason]');
        if (why) why.hidden = reason === null;
        const words = summary.querySelector<HTMLElement>('[data-form-reason-words]');
        if (words) words.textContent = reason === null ? '' : (rules.messages[reason] ?? '');

        summary.hidden = false;
        summary.focus();
    };

    const setSending = (yes: boolean): void => {
        sending = yes;
        if (yes) button.setAttribute('aria-disabled', 'true');
        else button.removeAttribute('aria-disabled');
        const words = yes ? (rules.messages['sending'] ?? '') : label;
        if (buttonWords && words !== '') buttonWords.textContent = words;
        if (status) status.textContent = yes ? (rules.messages['sending'] ?? '') : '';
    };

    const startCheck = (): void => {
        const key = turnstileBox?.dataset['turnstile'];
        if (turnstileBox && key) spamCheck ??= startSpamCheck(turnstileBox, key);
    };

    const post = async (data: FormData): Promise<Answer> => {
        try {
            const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            return (await response.json()) as Answer;
        } catch {
            return { done: false, reason: 'failed' };
        }
    };

    form.addEventListener('focusin', startCheck);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending) return;
        const data = new FormData(form);
        const problems = check(rules, data);
        if (Object.keys(problems).length > 0) return fail(problems, null);

        setSending(true);
        startCheck();
        if (spamCheck) {
            const token = await spamCheck.token();
            if (token === '') {
                setSending(false);
                return fail({}, 'spam');
            }
            data.set('cf-turnstile-response', token);
        }
        const answer = await post(data);
        setSending(false);

        if (answer.done) {
            body.hidden = true;
            done.hidden = false;
            done.focus();
            return;
        }
        // Each proof works once.
        spamCheck?.renew();
        if ('problems' in answer) fail(answer.problems, null);
        else fail({}, answer.reason);
    });

    // A field that was wrong is looked at again as it changes, and so is one that it makes needed (the phone for
    // WhatsApp); the others are left in peace until the form is sent. The summary stays, so nothing moves while
    // somebody types.
    const recheck = (event: Event): void => {
        const target = event.target as HTMLInputElement | null;
        const name = target?.name.replace(/\[\]$/, '');
        if (!name || Object.keys(shown).length === 0) return;
        const touched = rules.fields.filter((field) => (field.name === name || field.requiredWith?.field === name) && shown[field.name] !== undefined);
        if (touched.length === 0) return;
        const problems = check(rules, new FormData(form));
        for (const field of touched) showAt(field.name, problems[field.name] ?? null);
    };
    form.addEventListener('input', recheck);
    form.addEventListener('change', recheck);

    // A problem in the summary leads to its field, with the label above it in view.
    summary.addEventListener('click', (event) => {
        const link = (event.target as Element | null)?.closest<HTMLAnchorElement>('a[href^="#"]');
        const field = link ? document.getElementById(decodeURIComponent(link.hash.slice(1))) : null;
        if (!field) return;
        event.preventDefault();
        field.focus({ preventScroll: true });
        (field.closest('fieldset') ?? field.closest('[data-field]') ?? field).scrollIntoView({ block: 'center' });
    });
};

/** Starts every form of the page. Nothing in the editor's canvas is sent. */
export const startForms = (): void => {
    if (document.documentElement.hasAttribute('data-cms-canvas')) return;
    for (const form of document.querySelectorAll<HTMLFormElement>('form[data-form]')) {
        const json = form.querySelector('script[data-form-rules]')?.textContent;
        if (!json) continue;
        try {
            startForm(form, JSON.parse(json) as Rules);
        } catch {
            // Without its rules the form is sent the usual way, and the server still checks it.
        }
    }
};
