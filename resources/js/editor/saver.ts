import type { Operation, SaveAnswer } from './types';

// Autosave (BUILD-PLAN.md, architecture 3): 0.8 seconds after the last change, and at the latest 5 seconds after the
// first one not yet saved. One batch is on its way at a time. A batch keeps its id until it has an answer, so after a
// lost answer the same batch is sent again and the server applies it once (app/Cms/SaveDraft.php).

const QUIET = 800;
const AT_THE_LATEST = 5000;
const RETRY = [1000, 2000, 4000, 8000, 10000];

export type Trouble = null | 'offline' | 'signed-out' | { message: string };

interface Batch {
    batch: string;
    base: number;
    operations: Operation[];
    draw: string[];
}

export interface SaverEvents {
    /** Saving or not, and whether something stands in the way. */
    state(busy: boolean, trouble: Trouble): void;
    /** The answer to a batch, with the operations that were in it. */
    answer(answer: SaveAnswer, sent: Operation[]): void;
    /** The server refused the batch as a whole: it is dropped, and the editor starts again from the server's copy. */
    refused(message: string): void;
}

export class Saver {
    private waiting: Operation[] = [];
    private draw = new Set<string>();
    private sending: Batch | null = null;
    private timer: number | undefined;
    private firstChange = 0;
    private tries = 0;
    private idle: Array<() => void> = [];

    constructor(
        private readonly url: string,
        private readonly document: string,
        private version: number,
        private readonly events: SaverEvents,
    ) {}

    get base(): number {
        return this.version;
    }

    get busy(): boolean {
        return this.waiting.length > 0 || this.sending !== null;
    }

    /** The operations not sent yet, oldest first. */
    get unsent(): Operation[] {
        return this.waiting;
    }

    /** Queues operations, and the sections whose HTML should come back with the answer. */
    add(operations: Operation[], draw: string[] = []): void {
        for (const operation of operations) {
            // Typing in one field makes one change of it, from what was there before the typing began.
            const last = this.waiting[this.waiting.length - 1];
            if (operation.type === 'set' && last?.type === 'set' && last.path.join('.') === operation.path.join('.') && draw.length === 0) {
                this.waiting[this.waiting.length - 1] = { ...operation, from: last.from };
            } else {
                this.waiting.push(operation);
            }
        }
        draw.forEach((key) => this.draw.add(key));
        if (this.firstChange === 0) this.firstChange = Date.now();
        this.events.state(true, null);
        this.schedule();
    }

    /** Takes what is waiting to be sent for one field out of the queue: a question about that field decides it. */
    take(path: Operation['path']): Operation[] {
        const key = path.join('.');
        const taken = this.waiting.filter((operation) => operation.type === 'set' && operation.path.join('.') === key);
        this.waiting = this.waiting.filter((operation) => !taken.includes(operation));

        return taken;
    }

    /** Sends what is waiting now, without the quiet time. */
    now(): void {
        window.clearTimeout(this.timer);
        this.flush();
    }

    /** Resolves once everything is saved. */
    whenSaved(): Promise<void> {
        if (!this.busy) return Promise.resolve();
        this.now();
        return new Promise((resolve) => this.idle.push(resolve));
    }

    private schedule(): void {
        window.clearTimeout(this.timer);
        const delay = Math.max(0, Math.min(QUIET, AT_THE_LATEST - (Date.now() - this.firstChange)));
        this.timer = window.setTimeout(() => this.flush(), delay);
    }

    private flush(): void {
        if (this.sending !== null || this.waiting.length === 0) return;
        this.sending = { batch: crypto.randomUUID(), base: this.version, operations: this.waiting, draw: [...this.draw] };
        this.waiting = [];
        this.draw.clear();
        this.firstChange = 0;
        this.tries = 0;
        void this.send();
    }

    private async send(): Promise<void> {
        const batch = this.sending;
        if (batch === null) return;

        let response: Response;
        try {
            response = await fetch(this.url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ doc: this.document, ...batch }),
            });
        } catch {
            this.retry('offline');
            return;
        }

        if (response.status === 401 || response.status === 419) {
            this.retry('signed-out');
            return;
        }
        if (response.status === 403 || response.status === 404 || response.status === 422) {
            const message = await response.json().then((body: { message?: string }) => body.message ?? '').catch(() => '');
            this.sending = null;
            this.events.refused(message || 'This change could not be saved.');
            this.done();
            return;
        }
        if (!response.ok) {
            this.retry({ message: 'The server did not answer properly. Trying again…' });
            return;
        }

        let answer: SaveAnswer;
        try {
            answer = (await response.json()) as SaveAnswer;
        } catch {
            this.retry({ message: 'The answer of the server could not be read. Trying again…' });
            return;
        }

        this.sending = null;
        this.version = answer.latest?.version ?? answer.version;
        this.events.answer(answer, batch.operations);
        this.done();
    }

    private retry(trouble: Trouble): void {
        this.events.state(true, trouble);
        const delay = RETRY[Math.min(this.tries, RETRY.length - 1)] ?? 10000;
        this.tries++;
        window.setTimeout(() => void this.send(), delay);
    }

    private done(): void {
        if (this.waiting.length > 0) {
            this.events.state(true, null);
            this.flush();
            return;
        }
        this.events.state(false, null);
        this.idle.splice(0).forEach((resolve) => resolve());
    }
}
