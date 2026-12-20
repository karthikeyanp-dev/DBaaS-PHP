// What the editor (editor.ts) and the page in its iframe (canvas.ts) share, and the shapes the server sends.

export type Json = null | boolean | number | string | Json[] | { [key: string]: Json };
export type JsonObject = { [key: string]: Json };

/** A field or a list item, as app/Cms/Operations.php names it: ['sections', '01J…', 'cards', '01J…', 'title']. */
export type Path = string[];

/** The four operations (BUILD-PLAN.md, architecture 3). `from` and the whole item say what the person saw. */
export type Operation =
    | { type: 'set'; path: Path; value: Json; from: Json }
    | { type: 'insert'; path: Path; item: JsonObject; after: string | null }
    | { type: 'move'; path: Path; id: string; after: string | null }
    | { type: 'remove'; path: Path; item: JsonObject };

/** A field as App\Cms\Field::describe() gives it. */
export interface FieldDescription {
    kind: string;
    label: string;
    required?: boolean;
    help?: string;
    max?: number;
    min?: number;
    one?: string;
    item?: Record<string, FieldDescription>;
    fields?: Record<string, FieldDescription>;
    section?: SectionDescription;
}

/** A kind of section as App\Cms\Section::describe() gives it. */
export interface SectionDescription {
    type: string;
    label: string;
    fields: Record<string, FieldDescription>;
    options?: Record<string, FieldDescription>;
}

export interface DocumentSummary {
    id: string;
    kind: string;
    title: string;
    version: number;
    isPublished: boolean;
    live: string | null;
}

/** What the editor starts with (#cms-boot, from App\Http\Controllers\Admin\EditorController::show). */
export interface Boot {
    document: DocumentSummary;
    content: JsonObject;
    type: { kind: string; label: string; fields: Record<string, FieldDescription> };
    sections: Record<string, SectionDescription>;
    icons: Record<string, string>;
    urls: { canvas: string; save: string; publish: string; changes: string; pictures: string; upload: string; admin: string };
}

export interface Conflict {
    operation: Operation;
    problem: { reason: 'changed' | 'gone' | 'refused'; current?: Json; message?: string };
}

/** The answer to a save (App\Cms\SaveDraft, with the HTML of the sections the editor asked for). */
export interface SaveAnswer {
    version: number;
    isPublished: boolean;
    conflicts: Conflict[];
    latest?: { version: number; content: JsonObject };
    repeated?: true;
    html: Record<string, string | null>;
    order: string[];
}

/** What the editor knows about a field the canvas shows. */
export interface FieldInfo {
    kind: string;
    label: string;
    max?: number;
    required?: boolean;
}

/** What the editor knows about a list the canvas shows. */
export interface ListInfo {
    one: string;
    count: number;
}

/** The editor, as the canvas calls it. */
export interface EditorBridge {
    icons: Record<string, string>;
    field(path: string): FieldInfo | null;
    list(path: string): ListInfo | null;
    typed(path: string, value: string): void;
    leave(path: string): void;
    moved(list: string, id: string, after: string | null, place: number): void;
    pick(path: string): void;
    undo(): void;
    redo(): void;
}

/** The canvas, as the editor calls it (resources/js/canvas.ts). */
export interface CanvasApi {
    connect(editor: EditorBridge): void;
    setText(path: string, value: string): void;
    swap(key: string, html: string): void;
    order(keys: string[]): void;
    move(list: string, id: string, after: string | null): void;
    focus(path: string): boolean;
}

declare global {
    interface Window {
        cmsCanvas?: CanvasApi;
    }
}
