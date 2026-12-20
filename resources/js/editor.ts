import Alpine from 'alpinejs';

import { apply, copy, fieldInfo, inverse, labelOf, listInfo, same, sectionOf, valueAt } from './editor/content';
import { Saver, type Trouble } from './editor/saver';
import type { Boot, CanvasApi, Conflict, DocumentSummary, EditorBridge, Json, JsonObject, Operation, Path, SaveAnswer } from './editor/types';

// The editor (BUILD-PLAN.md, architecture 2 and 3). The page is drawn by the server in an iframe (the canvas, run by
// canvas.ts). Typed words show at once and are saved as `set` operations; any other change is saved and the server
// sends back the HTML of that section, so the design lives in the Blade templates only. Every change can be taken
// back, and autosave (editor/saver.ts) sends them in batches with ids.

interface Step {
    forward: Operation[];
    back: Operation[];
    /** The field typed into, while the typing goes on: more typing joins this step. */
    typing: string | null;
    at: number;
}

interface PublishDocument extends DocumentSummary {
    thisPage: boolean;
    changes: Array<{ path: string; label: string }>;
    problems: Array<{ path: string; message: string }>;
}

interface Picture {
    id: string;
    name: string;
    alt: string;
    src: string;
}

interface Clash {
    kind: 'changed' | 'gone' | 'refused' | 'reload';
    label: string;
    mine: string;
    theirs: string;
    message: string;
    operation: Operation | null;
    current: Json;
}

/** What the editor's own code changes on the reactive object Alpine makes of it. */
interface State {
    busy: boolean;
    trouble: string;
    isPublished: boolean;
    canUndo: boolean;
    canRedo: boolean;
    announcement: string;
    clash: Clash | null;
    openPicture(path: string): void;
    undo(): void;
    redo(): void;
}

type Refs = Record<'clash' | 'publish' | 'published' | 'picture', HTMLDialogElement> & { canvas: HTMLIFrameElement };

const TYPING_JOINS = 2000;
const TEXT_KINDS = ['text', 'paragraph'];

function readBoot(): Boot {
    return JSON.parse(document.getElementById('cms-boot')?.textContent ?? '{}') as Boot;
}

function csrf(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function asWords(value: Json): string {
    if (value === null || value === undefined || value === '') return '(empty)';
    return typeof value === 'string' ? value : JSON.stringify(value);
}

function editor() {
    const boot = readBoot();
    let content: JsonObject = copy(boot.content);
    let canvas: CanvasApi | null = null;
    const undoSteps: Step[] = [];
    const redoSteps: Step[] = [];
    const clashes: Clash[] = [];
    // The reactive copy of the object below, which Alpine makes, and its x-ref elements; set in init().
    let ui: State;
    let refs: Refs;

    const textual = (path: Path): boolean => TEXT_KINDS.includes(fieldInfo(boot, content, path)?.kind ?? '');

    /** Shows an operation on the page: words directly, anything else when the server's HTML comes back. */
    function show(operation: Operation): string[] {
        if (operation.type === 'set' && textual(operation.path)) {
            canvas?.setText(operation.path.join('.'), typeof operation.value === 'string' ? operation.value : '');
            return [];
        }
        if (operation.type === 'move') canvas?.move(operation.path.join('.'), operation.id, operation.after);
        const key = sectionOf(operation.path);
        return key === null ? [] : [key];
    }

    /** Applies operations to the editor's copy and gives the operations that take them back, last first. */
    function applyAll(operations: Operation[]): Operation[] {
        const back: Operation[] = [];
        for (const operation of operations) {
            const undo = inverse(content, operation);
            apply(content, operation);
            if (undo) back.unshift(undo);
        }
        return back;
    }

    function flags(): void {
        ui.canUndo = undoSteps.length > 0;
        ui.canRedo = redoSteps.length > 0;
    }

    /** A change the person made: kept for undo and saved. */
    function record(operations: Operation[], draw: string[], typing: string | null = null): void {
        const top = undoSteps[undoSteps.length - 1];
        const back = applyAll(operations);
        const first = operations[0];
        if (typing !== null && top?.typing === typing && Date.now() - top.at < TYPING_JOINS && first?.type === 'set' && top.forward[0]?.type === 'set') {
            top.forward = [{ ...first, from: top.forward[0].from }];
            top.at = Date.now();
        } else {
            undoSteps.push({ forward: operations, back, typing, at: Date.now() });
        }
        redoSteps.length = 0;
        saver.add(operations, draw);
        flags();
    }

    /** Takes a step back or forward again: its operations are applied, shown and saved like any other. */
    function replay(operations: Operation[]): void {
        const draw = new Set<string>();
        applyAll(operations);
        operations.forEach((operation) => show(operation).forEach((key) => draw.add(key)));
        saver.add(operations, [...draw]);
        flags();
    }

    function nextClash(): void {
        const clash = clashes.shift() ?? null;
        ui.clash = clash;
        if (clash) refs.clash.showModal();
    }

    function conflict({ operation, problem }: Conflict, later: Operation | undefined): void {
        const path = operation.path;
        const label = labelOf(boot, content, path);
        if (problem.reason === 'changed' && operation.type === 'set') {
            // One question per field, with the last words typed in it: words typed after this save, and a question
            // about the same field still open, are folded into it.
            const mine: Operation = later?.type === 'set' ? { ...operation, value: later.value } : operation;
            const current = problem.current ?? null;
            const key = path.join('.');
            const asked = [ui.clash, ...clashes].find((each) => each?.kind === 'changed' && each.operation?.path.join('.') === key);
            if (asked) {
                Object.assign(asked, { mine: asWords(mine.type === 'set' ? mine.value : null), theirs: asWords(current), operation: mine, current });
                return;
            }
            clashes.push({ kind: 'changed', label, mine: asWords(mine.type === 'set' ? mine.value : null), theirs: asWords(current), message: '', operation: mine, current });
        } else {
            const message =
                problem.reason === 'gone'
                    ? 'Somebody else deleted what you changed, so your change was not kept.'
                    : problem.reason === 'refused'
                      ? (problem.message ?? 'This change is not allowed.')
                      : 'Somebody else changed this at the same time, and their change was kept.';
            clashes.push({ kind: problem.reason === 'changed' ? 'refused' : problem.reason, label, mine: '', theirs: '', message, operation: null, current: null });
        }
    }

    function answered(answer: SaveAnswer): void {
        ui.isPublished = answer.isPublished;

        // What is still waiting to be sent for a field in question waits for the answer to the question instead.
        const later = new Map<string, Operation>();
        for (const { operation, problem } of answer.conflicts) {
            if (problem.reason !== 'changed' || operation.type !== 'set') continue;
            const taken = saver.take(operation.path);
            const last = taken[taken.length - 1];
            if (last) later.set(operation.path.join('.'), last);
        }

        if (answer.latest) {
            // Somebody else saved in between, or a change was not kept: the server's copy, with what is not sent yet on top.
            const before = content;
            content = copy(answer.latest.content);
            saver.unsent.forEach((operation) => apply(content, operation));
            for (const key of ['hero', ...answer.order]) {
                const html = answer.html[key];
                const was = key === 'hero' ? valueAt(before, ['hero']) : valueAt(before, ['sections', key]);
                const now = key === 'hero' ? valueAt(content, ['hero']) : valueAt(content, ['sections', key]);
                if (typeof html === 'string' && !same(was, now)) canvas?.swap(key, html);
            }
            canvas?.order(answer.order);
        } else {
            for (const [key, html] of Object.entries(answer.html)) {
                if (typeof html === 'string') canvas?.swap(key, html);
            }
        }

        // What is not sent yet was drawn before the swap: draw its words again.
        saver.unsent.forEach((operation) => {
            if (operation.type === 'set' && textual(operation.path)) show(operation);
        });

        answer.conflicts.forEach((each) => conflict(each, later.get(each.operation.path.join('.'))));
        if (!ui.clash) nextClash();
    }

    const saver = new Saver(boot.urls.save, boot.document.id, boot.document.version, {
        state(busy: boolean, trouble: Trouble) {
            ui.busy = busy;
            ui.trouble =
                trouble === null
                    ? ''
                    : trouble === 'offline'
                      ? 'Not saved yet: there is no connection. Trying again…'
                      : trouble === 'signed-out'
                        ? 'Not saved yet: you are signed out. Sign in again in another tab of this browser; nothing is lost.'
                        : `Not saved yet: ${trouble.message}`;
        },
        answer: (answer) => answered(answer),
        refused(message: string) {
            clashes.push({ kind: 'reload', label: 'This change could not be saved.', mine: '', theirs: '', message: `${message} The page will be loaded again as it is saved.`, operation: null, current: null });
            if (!ui.clash) nextClash();
        },
    });

    const bridge: EditorBridge = {
        icons: boot.icons,
        field: (path) => fieldInfo(boot, content, path.split('.')),
        list: (path) => listInfo(boot, content, path.split('.')),
        typed(path, value) {
            const parts = path.split('.');
            record([{ type: 'set', path: parts, value, from: valueAt(content, parts) }], [], path);
        },
        leave(path) {
            const top = undoSteps[undoSteps.length - 1];
            if (top?.typing === path) top.typing = null;
        },
        moved(list, id, after, place) {
            const path = list.split('.');
            const key = sectionOf(path);
            record([{ type: 'move', path, id, after }], key === null ? [] : [key]);
            const one = listInfo(boot, content, path)?.one ?? 'Item';
            ui.announcement = `${one} moved to place ${place}.`;
        },
        pick: (path) => ui.openPicture(path),
        undo: () => ui.undo(),
        redo: () => ui.redo(),
    };

    return {
        widths: { computer: 'Computer', tablet: 'Tablet', phone: 'Phone' } as Record<string, string>,
        width: 'computer',
        busy: false,
        trouble: '',
        isPublished: boot.document.isPublished,
        live: boot.document.live,
        canUndo: false,
        canRedo: false,
        announcement: '',
        clash: null as Clash | null,
        publishing: { open: false, loading: false, note: '', documents: [] as PublishDocument[], ticked: {} as Record<string, boolean> },
        publishedText: '',
        picking: { path: null as string | null, label: '', search: '', loading: false, uploading: false, message: '', pictures: [] as Picture[] },
        get statusText(): string {
            if (this.busy) return 'Saving…';
            return this.isPublished ? 'Saved. Everything is live.' : 'Saved. Not live yet.';
        },

        get canPublish(): boolean {
            const ticked = this.publishing.documents.filter((document) => this.publishing.ticked[document.id]);
            return !this.publishing.loading && ticked.length > 0 && ticked.every((document) => document.problems.length === 0);
        },

        init() {
            ui = this;
            refs = (this as unknown as { $refs: Refs }).$refs;
            const frame = refs.canvas;
            frame.addEventListener('load', () => {
                canvas = frame.contentWindow?.cmsCanvas ?? null;
                canvas?.connect(bridge);
            });
            frame.src = boot.urls.canvas;

            document.addEventListener('keydown', (event) => {
                if (!(event.ctrlKey || event.metaKey) || (event.target as Element | null)?.closest('dialog')) return;
                const key = event.key.toLowerCase();
                if (key === 'z' || key === 'y') {
                    event.preventDefault();
                    if (key === 'y' || event.shiftKey) this.redo();
                    else this.undo();
                }
            });
            window.addEventListener('beforeunload', (event) => {
                if (saver.busy) event.preventDefault();
            });
        },

        undo() {
            const step = undoSteps.pop();
            if (!step) return;
            replay(step.back);
            redoSteps.push(step);
            flags();
        },

        redo() {
            const step = redoSteps.pop();
            if (!step) return;
            replay(step.forward);
            undoSteps.push({ ...step, typing: null });
            flags();
        },

        labelOf(path: string): string {
            return labelOf(boot, content, path.split('.'));
        },

        answerClash(useMine: boolean) {
            const clash = this.clash;
            refs.clash.close();
            this.clash = null;
            if (clash?.kind === 'reload') {
                window.location.reload();
                return;
            }
            if (useMine && clash?.operation?.type === 'set') {
                const operation: Operation = { type: 'set', path: clash.operation.path, value: clash.operation.value, from: clash.current };
                record([operation], show(operation));
            }
            nextClash();
        },

        async openPublish() {
            this.publishing = { open: true, loading: true, note: '', documents: [], ticked: {} };
            refs.publish.showModal();
            await saver.whenSaved();
            await this.loadChanges();
        },

        async loadChanges() {
            this.publishing.loading = true;
            try {
                const response = await fetch(boot.urls.changes, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!response.ok) throw new Error(String(response.status));
                const body = (await response.json()) as { documents: PublishDocument[] };
                this.publishing.documents = body.documents;
                this.publishing.ticked = Object.fromEntries(body.documents.map((document) => [document.id, document.thisPage]));
            } catch {
                this.publishing.note = 'What changed could not be loaded. Close this window and try again.';
            }
            this.publishing.loading = false;
        },

        async publishNow() {
            const versions = Object.fromEntries(
                this.publishing.documents.filter((document) => this.publishing.ticked[document.id]).map((document) => [document.id, document.version]),
            );
            this.publishing.loading = true;
            let answer: { published: boolean; stale?: string[]; documents?: Record<string, { isPublished: boolean }>; milliseconds: number };
            try {
                const response = await fetch(boot.urls.publish, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    credentials: 'same-origin',
                    body: JSON.stringify({ versions }),
                });
                if (!response.ok) throw new Error(String(response.status));
                answer = (await response.json()) as typeof answer;
            } catch {
                this.publishing.loading = false;
                this.publishing.note = 'Publishing did not work: nothing went live. Try again in a moment.';
                return;
            }

            if (!answer.published) {
                this.publishing.note = answer.stale
                    ? 'Somebody saved more changes in the meantime. Here is the list as it is now: look at it again before publishing.'
                    : 'Some things have to be done before this can go live.';
                await this.loadChanges();
                return;
            }

            this.isPublished = answer.documents?.[boot.document.id]?.isPublished ?? this.isPublished;
            refs.publish.close();
            const seconds = (answer.milliseconds / 1000).toLocaleString('en-GB', { maximumFractionDigits: 1 });
            this.publishedText = `Visitors see the changes now. Publishing took ${seconds} seconds.`;
            refs.published.showModal();
        },

        showMe(path: string) {
            refs.publish.close();
            canvas?.focus(path);
        },

        openPicture(path: string) {
            this.picking = { path, label: `For: ${labelOf(boot, content, path.split('.'))}`, search: '', loading: false, uploading: false, message: '', pictures: [] };
            refs.picture.showModal();
            void this.loadPictures();
        },

        async loadPictures() {
            this.picking.loading = true;
            try {
                const url = new URL(boot.urls.pictures, window.location.href);
                if (this.picking.search.trim() !== '') url.searchParams.set('q', this.picking.search.trim());
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!response.ok) throw new Error(String(response.status));
                this.picking.pictures = ((await response.json()) as { pictures: Picture[] }).pictures;
                this.picking.message = '';
            } catch {
                this.picking.message = 'The pictures could not be loaded. Try again in a moment.';
            }
            this.picking.loading = false;
        },

        choosePicture(picture: Picture) {
            const path = this.picking.path;
            if (path === null) return;
            const parts = [...path.split('.'), 'file'];
            const operation: Operation = { type: 'set', path: parts, value: picture.id, from: valueAt(content, parts) };
            if (!same(operation.value, operation.from)) record([operation], show(operation));
            refs.picture.close();
            canvas?.focus(path);
        },

        async upload(event: Event) {
            const input = event.target as HTMLInputElement;
            const file = input.files?.[0];
            input.value = '';
            if (!file) return;

            const form = new FormData();
            form.append('file', file);
            this.picking.uploading = true;
            this.picking.message = '';
            try {
                const response = await fetch(boot.urls.upload, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    credentials: 'same-origin',
                    body: form,
                });
                const body = (await response.json().catch(() => ({}))) as { picture?: Picture; message?: string };
                if (!response.ok || !body.picture) {
                    this.picking.message = body.message ?? 'The picture could not be added. Try again in a moment.';
                } else {
                    this.choosePicture(body.picture);
                }
            } catch {
                this.picking.message = 'The picture could not be added: there is no connection.';
            }
            this.picking.uploading = false;
        },
    };
}

Alpine.data('editor', editor);
Alpine.start();
