// The website's own script. Pages must work without it: it only improves what the server has drawn.

import { startCookies } from './cookies';
import { startForms } from './forms';

document.documentElement.classList.add('js');

startCookies();
startForms();

// The drop-downs of the menu bar open under the mouse and with their arrow button, and close when the mouse or the
// keyboard moves on, or with Escape (components/site/header.blade.php).
for (const item of document.querySelectorAll<HTMLElement>('[data-dropdown]')) {
    const button = item.querySelector<HTMLButtonElement>('[data-dropdown-button]');
    if (!button) continue;
    const isOpen = (): boolean => button.getAttribute('aria-expanded') === 'true';
    const open = (yes: boolean): void => button.setAttribute('aria-expanded', String(yes));

    item.addEventListener('pointerenter', (event) => event.pointerType === 'mouse' && open(true));
    item.addEventListener('pointerleave', (event) => event.pointerType === 'mouse' && open(false));
    item.addEventListener('focusout', (event) => {
        if (!item.contains(event.relatedTarget as Node | null)) open(false);
    });
    item.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !isOpen()) return;
        event.stopPropagation();
        open(false);
        button.focus();
    });
    button.addEventListener('click', () => open(!isOpen()));
}

// The phone menu (a <details>) also closes with Escape, and gives the keyboard back to its button.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const menu = document.querySelector<HTMLDetailsElement>('details[data-phone-menu][open]');
    if (!menu) return;
    menu.open = false;
    menu.querySelector('summary')?.focus();
});

// A video behind its cover picture loads nothing until the visitor presses play. Without this script the play button
// is a link to the video file itself. In the editor's canvas a press selects the video instead.
document.addEventListener('click', (event) => {
    const button = (event.target as Element | null)?.closest<HTMLAnchorElement>('a[data-video-src]');
    if (!button || document.documentElement.hasAttribute('data-cms-canvas')) return;

    const frame = button.closest<HTMLElement>('[data-video]');
    if (!frame) return;
    event.preventDefault();

    const video = document.createElement('video');
    video.controls = true;
    video.autoplay = true;
    video.playsInline = true;
    video.className = 'size-full object-cover';
    video.setAttribute('aria-label', button.getAttribute('aria-label') ?? '');
    const cover = frame.querySelector('img');
    if (cover) video.poster = cover.currentSrc || cover.src;

    const source = document.createElement('source');
    source.src = button.dataset.videoSrc ?? '';
    source.type = button.dataset.videoType ?? '';
    video.append(source);

    frame.replaceChildren(video);
    video.focus();
});

// A YouTube or Vimeo video behind its cover picture: the frame from youtube-nocookie.com or player.vimeo.com is made
// only when the visitor presses play (App\Support\VideoPlayer). Without this script the button opens the video's page.
document.addEventListener('click', (event) => {
    const button = (event.target as Element | null)?.closest<HTMLAnchorElement>('a[data-embed-src]');
    if (!button || document.documentElement.hasAttribute('data-cms-canvas')) return;

    const frame = button.closest<HTMLElement>('[data-video]');
    if (!frame) return;
    event.preventDefault();

    const player = document.createElement('iframe');
    player.src = button.dataset.embedSrc ?? '';
    player.title = button.getAttribute('aria-label') ?? '';
    player.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
    player.allowFullscreen = true;
    player.className = 'size-full border-0';
    frame.replaceChildren(player);
    player.focus();
});

// "Apply now" on a role leads to ?role=<key>#<form>, and "Request a copy" on a certificate to its form: the role is
// chosen, or the certificate ticked, there. A link with ?role= from elsewhere chooses the role when the page opens.
// Without this script the links only lead to the form.
const chooseRole = (form: ParentNode, role: string): void => {
    const select = form.querySelector<HTMLSelectElement>('select[name="role"]');
    if (select && [...select.options].some((option) => option.value === role)) select.value = role;
};

const wantedRole = new URLSearchParams(window.location.search).get('role');
if (wantedRole) chooseRole(document, wantedRole);

document.addEventListener('click', (event) => {
    const link = (event.target as Element | null)?.closest<HTMLAnchorElement>('a[data-choose-role], a[data-choose-certificate]');
    if (!link || document.documentElement.hasAttribute('data-cms-canvas')) return;
    const target = document.getElementById(decodeURIComponent(link.hash.slice(1)));
    if (!target) return;

    const role = link.dataset.chooseRole;
    if (role !== undefined) {
        // The same page: no need to load it again for the address to change.
        event.preventDefault();
        chooseRole(target, role);
        history.replaceState(null, '', link.href);
        target.scrollIntoView();
        target.querySelector<HTMLSelectElement>('select[name="role"]')?.focus({ preventScroll: true });
    }
    const certificate = link.dataset.chooseCertificate;
    if (certificate !== undefined) {
        for (const box of target.querySelectorAll<HTMLInputElement>('input[name="certificates[]"]')) {
            if (box.value === certificate) box.checked = true;
        }
    }
});

// The team buttons of a job board show the roles of one team, or all of them, and say how many are shown. They are
// hidden without this script, which leaves every role in view.
for (const board of document.querySelectorAll<HTMLElement>('[data-job-board]')) {
    const filters = board.querySelector<HTMLElement>('[data-job-filters]');
    if (!filters) continue;
    const buttons = [...filters.querySelectorAll<HTMLButtonElement>('button[data-team]')];
    const roles = [...board.querySelectorAll<HTMLElement>('li[data-team]')];
    const count = board.querySelector<HTMLElement>('[data-job-count]');
    filters.hidden = false;

    for (const button of buttons) {
        button.addEventListener('click', () => {
            const team = button.dataset.team ?? '';
            for (const other of buttons) other.setAttribute('aria-pressed', String(other === button));
            let shown = 0;
            for (const role of roles) {
                role.hidden = team !== '' && role.dataset.team !== team;
                if (!role.hidden) shown++;
            }
            if (count) {
                const words = (shown === 1 ? count.dataset.one : count.dataset.many) ?? '';
                count.textContent = words.replace('{count}', String(shown));
            }
        });
    }
}
