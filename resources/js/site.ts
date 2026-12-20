// The website's own script. The cookie notice, the phone menu and Turnstile are added in Phases 3 and 4.
// Pages must work without it: it only improves what the server has drawn.

document.documentElement.classList.add('js');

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
