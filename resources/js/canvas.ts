import Sortable from 'sortablejs';

import type { CanvasApi, EditorBridge, ListInfo } from './editor/types';

// The page in the editor's iframe (the canvas). The server draws it with the website's own templates, marked with
// data-cms-* attributes (app/Cms/EditMarks.php); this script makes the marked parts editable and tells the editor
// (editor.ts, in the window around it) what the person does. It never saves anything itself. Visitors never get it.

let editor: EditorBridge | null = null;
const sortables = new Map<HTMLElement, Sortable>();
const TEXT = '[data-cms-path][data-cms-kind="text"], [data-cms-path][data-cms-kind="paragraph"]';

function quoted(value: string): string {
    return CSS.escape(value);
}

/** The elements in root that match, root itself included. */
function within<T extends HTMLElement>(root: ParentNode, selector: string): T[] {
    const found = [...root.querySelectorAll<T>(selector)];
    return root instanceof HTMLElement && root.matches(selector) ? [root as T, ...found] : found;
}

/** The words of an editable part as the person typed them: line breaks as \n, and not as the CSS shows them. */
function readText(node: Node): string {
    let text = '';
    node.childNodes.forEach((child) => {
        if (child.nodeType === Node.TEXT_NODE) {
            text += child.textContent ?? '';
        } else if (child instanceof HTMLBRElement) {
            text += '\n';
        } else if (child instanceof HTMLElement && !child.classList.contains('cms-bar')) {
            const block = /^(DIV|P)$/.test(child.tagName) && text !== '' && !text.endsWith('\n');
            text += (block ? '\n' : '') + readText(child);
        }
    });
    return text;
}

function valueOf(element: HTMLElement): string {
    const text = readText(element);
    return element.dataset['cmsKind'] === 'paragraph' ? text.replace(/\r/g, '').replace(/\n+$/, '') : text.replace(/\s*\n\s*/g, ' ');
}

function writeText(element: HTMLElement, value: string): void {
    if (element.dataset['cmsKind'] !== 'paragraph') {
        element.textContent = value;
        return;
    }
    const lines = value.split('\n');
    element.replaceChildren(...lines.flatMap((line, index) => (index === 0 ? [document.createTextNode(line)] : [document.createElement('br'), document.createTextNode(line)])));
}

function caretToEnd(element: HTMLElement): void {
    const range = document.createRange();
    range.selectNodeContents(element);
    range.collapse(false);
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(range);
}

/** How many characters stand before the caret in an editable part. */
function caretOffset(element: HTMLElement): number | null {
    const selection = window.getSelection();
    if (!selection || selection.rangeCount === 0 || !element.contains(selection.anchorNode)) return null;
    const range = selection.getRangeAt(0).cloneRange();
    range.setStart(element, 0);
    return range.toString().length;
}

function setCaret(element: HTMLElement, offset: number): void {
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    let left = offset;
    for (let node = walker.nextNode(); node !== null; node = walker.nextNode()) {
        const length = node.textContent?.length ?? 0;
        if (left <= length) {
            const range = document.createRange();
            range.setStart(node, left);
            range.collapse(true);
            window.getSelection()?.removeAllRanges();
            window.getSelection()?.addRange(range);
            return;
        }
        left -= length;
    }
    caretToEnd(element);
}

function makeEditable(element: HTMLElement): void {
    const path = element.dataset['cmsPath'] ?? '';
    const field = editor?.field(path);
    if (!field) return;

    element.contentEditable = 'plaintext-only';
    if (element.contentEditable !== 'plaintext-only') element.contentEditable = 'true';
    element.dataset['cmsEditable'] = '';
    element.dataset['placeholder'] = field.label;
    element.setAttribute('role', 'textbox');
    element.setAttribute('aria-label', field.label);
    if (element.dataset['cmsKind'] === 'paragraph') element.setAttribute('aria-multiline', 'true');
    if (field.required) element.setAttribute('aria-required', 'true');
    if (field.max !== undefined) element.dataset['cmsMax'] = String(field.max);
    element.spellcheck = true;
}

function makePickable(element: HTMLElement): void {
    const path = element.dataset['cmsPath'] ?? '';
    const field = editor?.field(path);
    if (!field) return;

    element.dataset['cmsPick'] = '';
    element.tabIndex = 0;
    element.setAttribute('role', 'button');
    element.setAttribute('aria-label', `Change: ${field.label}`);
    if (!element.querySelector(':scope > .cms-pick-label')) {
        const label = document.createElement('span');
        label.className = 'cms-pick-label';
        label.textContent = `Change: ${field.label}`;
        label.setAttribute('aria-hidden', 'true');
        element.append(label);
    }
}

function itemsOf(list: HTMLElement): HTMLElement[] {
    return [...list.children].filter((child): child is HTMLElement => child instanceof HTMLElement && child.hasAttribute('data-cms-item'));
}

function barButton(className: string, label: string, icon: string, focusKey: string): HTMLButtonElement {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    button.setAttribute('aria-label', label);
    button.dataset['cmsFocus'] = focusKey;
    button.innerHTML = icon;
    return button;
}

/** Adds the bar of every item of a list: Move (drag it, or the arrow keys), one place earlier, one place later. */
function addBars(list: HTMLElement, info: ListInfo): void {
    const path = list.dataset['cmsList'] ?? '';
    const items = itemsOf(list);
    const one = info.one.toLowerCase();
    const icons = editor?.icons ?? {};

    items.forEach((item, index) => {
        item.querySelector(':scope > .cms-bar')?.remove();
        const id = item.dataset['cmsItem'] ?? '';
        const place = `${one} ${index + 1}`;
        const bar = document.createElement('div');
        bar.className = 'cms-bar';
        bar.setAttribute('role', 'group');
        bar.setAttribute('aria-label', `${info.one} ${index + 1}`);
        if (item.offsetHeight < 80) bar.dataset['above'] = '';

        const move = barButton('cms-move', `Move ${place} of ${items.length}`, icons['menu'] ?? '', `move:${path}:${id}`);
        move.title = 'Drag it, or use the arrow keys';
        const earlier = barButton('cms-earlier', `Move ${place} one place earlier`, icons['arrow-right'] ?? '', `earlier:${path}:${id}`);
        const later = barButton('cms-later', `Move ${place} one place later`, icons['arrow-right'] ?? '', `later:${path}:${id}`);
        earlier.disabled = index === 0;
        later.disabled = index === items.length - 1;
        bar.append(move, earlier, later);
        item.append(bar);
    });
}

function refreshBars(list: HTMLElement): void {
    const info = editor?.list(list.dataset['cmsList'] ?? '');
    if (info) addBars(list, { ...info, count: itemsOf(list).length });
}

function afterOf(item: HTMLElement): string | null {
    let previous = item.previousElementSibling;
    while (previous && !previous.hasAttribute('data-cms-item')) previous = previous.previousElementSibling;
    return previous instanceof HTMLElement ? (previous.dataset['cmsItem'] ?? null) : null;
}

function focusKey(key: string): void {
    document.querySelector<HTMLElement>(`[data-cms-focus="${quoted(key)}"]`)?.focus();
}

/** Moves an item one place earlier or later, from the keyboard or the two arrows, and keeps the focus on it. */
function moveBy(item: HTMLElement, by: -1 | 1, keep: string): void {
    const list = item.parentElement;
    if (!list) return;
    const items = itemsOf(list);
    const from = items.indexOf(item);
    const to = from + by;
    const target = items[to];
    if (from < 0 || !target) return;

    if (by < 0) target.before(item);
    else target.after(item);
    refreshBars(list);
    focusKey(keep);
    editor?.moved(list.dataset['cmsList'] ?? '', item.dataset['cmsItem'] ?? '', afterOf(item), to + 1);
}

function makeSortable(list: HTMLElement): void {
    const info = editor?.list(list.dataset['cmsList'] ?? '');
    if (!info) return;
    addBars(list, info);

    let cancelled = false;
    let next: Element | null = null;
    const escape = (event: KeyboardEvent): void => {
        if (event.key !== 'Escape') return;
        cancelled = true;
        document.dispatchEvent(new PointerEvent('pointerup', { bubbles: true }));
        document.dispatchEvent(new MouseEvent('mouseup', { bubbles: true }));
    };

    sortables.get(list)?.destroy();
    sortables.set(
        list,
        Sortable.create(list, {
            handle: '.cms-move',
            draggable: '[data-cms-item]',
            animation: 150,
            forceFallback: true,
            ghostClass: 'cms-ghost',
            chosenClass: 'cms-dragged',
            onStart(event) {
                cancelled = false;
                next = event.item.nextElementSibling;
                document.addEventListener('keydown', escape, true);
            },
            onEnd(event) {
                document.removeEventListener('keydown', escape, true);
                if (cancelled) {
                    list.insertBefore(event.item, next);
                    refreshBars(list);
                    return;
                }
                if (event.oldIndex === event.newIndex) return;
                refreshBars(list);
                editor?.moved(list.dataset['cmsList'] ?? '', event.item.dataset['cmsItem'] ?? '', afterOf(event.item), itemsOf(list).indexOf(event.item) + 1);
            },
        }),
    );
}

function prepare(root: ParentNode): void {
    within(root, TEXT).forEach(makeEditable);
    within(root, '[data-cms-path][data-cms-kind="picture"]').forEach(makePickable);
    within(root, '[data-cms-list]').forEach(makeSortable);
}

function forget(root: ParentNode): void {
    within(root, '[data-cms-list]').forEach((list) => {
        sortables.get(list)?.destroy();
        sortables.delete(list);
    });
}

function editableOf(target: EventTarget | null): HTMLElement | null {
    return target instanceof Element ? target.closest<HTMLElement>('[data-cms-editable]') : null;
}

function listen(): void {
    document.addEventListener('input', (event) => {
        const element = editableOf(event.target);
        if (element) editor?.typed(element.dataset['cmsPath'] ?? '', valueOf(element));
    });

    document.addEventListener('beforeinput', (event) => {
        const element = editableOf(event.target);
        if (!element) return;
        if (element.dataset['cmsKind'] !== 'paragraph' && (event.inputType === 'insertParagraph' || event.inputType === 'insertLineBreak')) {
            event.preventDefault();
            return;
        }
        const max = Number(element.dataset['cmsMax'] ?? 0);
        if (max > 0 && event.inputType.startsWith('insert') && event.data) {
            const selected = window.getSelection()?.toString().length ?? 0;
            if (valueOf(element).length - selected + event.data.length > max) event.preventDefault();
        }
    });

    document.addEventListener('paste', (event) => {
        const element = editableOf(event.target);
        if (!element) return;
        event.preventDefault();
        let text = event.clipboardData?.getData('text/plain') ?? '';
        if (element.dataset['cmsKind'] !== 'paragraph') text = text.replace(/\s*\n\s*/g, ' ');
        const max = Number(element.dataset['cmsMax'] ?? 0);
        if (max > 0) {
            const room = max - valueOf(element).length + (window.getSelection()?.toString().length ?? 0);
            text = text.slice(0, Math.max(0, room));
        }
        document.execCommand('insertText', false, text);
    });

    document.addEventListener('focusout', (event) => {
        const element = editableOf(event.target);
        if (element) editor?.leave(element.dataset['cmsPath'] ?? '');
    });

    document.addEventListener('keydown', (event) => {
        const target = event.target instanceof HTMLElement ? event.target : null;
        if ((event.ctrlKey || event.metaKey) && ['z', 'y'].includes(event.key.toLowerCase())) {
            event.preventDefault();
            if (event.key.toLowerCase() === 'y' || event.shiftKey) editor?.redo();
            else editor?.undo();
            return;
        }
        if (event.key === 'Enter' && target?.matches('[data-cms-editable]') && target.dataset['cmsKind'] !== 'paragraph') {
            event.preventDefault();
            return;
        }
        if ((event.key === 'Enter' || event.key === ' ') && target?.hasAttribute('data-cms-pick')) {
            event.preventDefault();
            editor?.pick(target.dataset['cmsPath'] ?? '');
            return;
        }
        if (target?.classList.contains('cms-move')) {
            const by = event.key === 'ArrowLeft' || event.key === 'ArrowUp' ? -1 : event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1 : 0;
            const item = target.closest<HTMLElement>('[data-cms-item]');
            if (by !== 0 && item) {
                event.preventDefault();
                const list = item.parentElement?.dataset['cmsList'] ?? '';
                moveBy(item, by, `move:${list}:${item.dataset['cmsItem'] ?? ''}`);
            }
        }
    });

    // Nothing in the canvas is sent: a form's button is only part of the page being changed.
    document.addEventListener('submit', (event) => event.preventDefault(), true);

    // Nothing in the canvas leads anywhere: a press on a link puts the cursor in its words, and a picture opens the
    // picture window.
    document.addEventListener(
        'click',
        (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (target?.closest('a')) event.preventDefault();

            const button = target?.closest<HTMLButtonElement>('.cms-bar button');
            const item = button?.closest<HTMLElement>('[data-cms-item]');
            if (button && item && !button.classList.contains('cms-move')) {
                const list = item.parentElement?.dataset['cmsList'] ?? '';
                const id = item.dataset['cmsItem'] ?? '';
                const earlier = button.classList.contains('cms-earlier');
                moveBy(item, earlier ? -1 : 1, `${earlier ? 'earlier' : 'later'}:${list}:${id}`);
                return;
            }

            const pick = target?.closest<HTMLElement>('[data-cms-pick]');
            if (pick) editor?.pick(pick.dataset['cmsPath'] ?? '');
        },
        true,
    );
}

const api: CanvasApi = {
    connect(bridge) {
        const first = editor === null;
        editor = bridge;
        if (first) listen();
        prepare(document);
    },

    setText(path, value) {
        const element = document.querySelector<HTMLElement>(`[data-cms-path="${quoted(path)}"]`);
        if (!element || valueOf(element) === value) return;
        const focused = document.activeElement === element;
        writeText(element, value);
        if (focused) caretToEnd(element);
    },

    swap(key, html) {
        const old = document.querySelector<HTMLElement>(`[data-cms-section="${quoted(key)}"]`);
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        const fresh = template.content.firstElementChild;
        if (!old || !(fresh instanceof HTMLElement)) return;

        // The focus and the caret stay where they were, if that part is still there.
        const active = document.activeElement instanceof HTMLElement && old.contains(document.activeElement) ? document.activeElement : null;
        const path = active?.dataset['cmsPath'] ?? null;
        const key_ = active?.dataset['cmsFocus'] ?? null;
        const caret = active?.hasAttribute('data-cms-editable') ? caretOffset(active) : null;

        forget(old);
        old.replaceWith(fresh);
        prepare(fresh);

        const again = path !== null ? fresh.querySelector<HTMLElement>(`[data-cms-path="${quoted(path)}"]`) : key_ !== null ? fresh.querySelector<HTMLElement>(`[data-cms-focus="${quoted(key_)}"]`) : null;
        if (again) {
            again.focus({ preventScroll: true });
            if (caret !== null) setCaret(again, caret);
        }
    },

    order(keys) {
        const main = document.querySelector('main');
        if (!main) return;
        let previous: Element | null = main.querySelector('[data-cms-section="hero"]');
        for (const key of keys) {
            const section = main.querySelector(`[data-cms-section="${quoted(key)}"]`);
            if (!section) continue;
            if (previous && previous.nextElementSibling !== section) previous.after(section);
            previous = section;
        }
    },

    move(list, id, after) {
        const element = document.querySelector<HTMLElement>(`[data-cms-list="${quoted(list)}"]`);
        const item = element ? itemsOf(element).find((each) => each.dataset['cmsItem'] === id) : undefined;
        if (!element || !item) return;
        const active = document.activeElement instanceof HTMLElement && item.contains(document.activeElement) ? document.activeElement : null;
        const target = after === null ? null : itemsOf(element).find((each) => each.dataset['cmsItem'] === after);
        if (after === null) element.prepend(item);
        else if (target) target.after(item);
        else element.append(item);
        refreshBars(element);
        active?.focus({ preventScroll: true });
    },

    focus(path) {
        // A problem can name a part inside a field (a picture's file, a link's target), which has no mark of its own: the
        // nearest marked part around it is shown instead, the picture or the item that holds it.
        let element: HTMLElement | null = null;
        for (let parts = path.split('.'); parts.length > 0 && !element; parts = parts.slice(0, -1)) {
            element =
                document.querySelector<HTMLElement>(`[data-cms-path="${quoted(parts.join('.'))}"]`) ??
                document.querySelector<HTMLElement>(`[data-cms-item="${quoted(parts[parts.length - 1] ?? '')}"]`)?.querySelector<HTMLElement>('[data-cms-editable], [data-cms-pick]') ??
                null;
        }
        if (!element) return false;
        const target = element.matches('[data-cms-editable], [data-cms-pick]') ? element : (element.querySelector<HTMLElement>('[data-cms-editable], [data-cms-pick]') ?? element);
        target.scrollIntoView({ block: 'center' });
        target.focus({ preventScroll: true });
        if (target.hasAttribute('data-cms-editable')) caretToEnd(target);
        return true;
    },
};

window.cmsCanvas = api;
