// The website's own script. The cookie notice and Turnstile are added in Phase 4.
// Pages must work without it: it only improves what the server has drawn.

document.documentElement.classList.add('js');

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
