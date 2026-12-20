import type { Boot, FieldDescription, FieldInfo, Json, JsonObject, ListInfo, Operation, Path } from './types';

// The editor's copy of the draft. It applies the person's operations at once, so the page and `from` are always what
// the person sees, and works out the operation that takes each one back. The server applies them again and has the
// last word (app/Cms/Operations.php): this copy only has to agree with it for what the editor itself sends.

export function isObject(value: Json | undefined): value is JsonObject {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function itemOf(list: Json | undefined, id: string): JsonObject | null {
    return Array.isArray(list) ? (list.find((item) => isObject(item) && item['id'] === id) as JsonObject | undefined) ?? null : null;
}

/** A copy that can be changed without touching the original. */
export function copy<T extends Json>(value: T): T {
    return structuredClone(value);
}

/** The same content: empty and "no" count as nothing, as on the server. */
export function same(a: Json | undefined, b: Json | undefined): boolean {
    const normal = (value: Json | undefined): Json => (value === undefined || value === '' || value === false ? null : value);
    return JSON.stringify(normal(a)) === JSON.stringify(normal(b));
}

/** The value at a path, or null when nothing is there. */
export function valueAt(content: JsonObject, path: Path): Json {
    let here: Json = content;
    for (const part of path) {
        if (Array.isArray(here)) here = itemOf(here, part);
        else if (isObject(here)) here = here[part] ?? null;
        else return null;
    }
    return here ?? null;
}

/** The list at a path, made if it is not there. */
function listAt(content: JsonObject, path: Path): Json[] | null {
    const parent = path.length === 1 ? content : valueAt(content, path.slice(0, -1));
    const name = path[path.length - 1];
    if (!isObject(parent) || name === undefined) return null;
    if (!Array.isArray(parent[name])) parent[name] = [];
    return parent[name] as Json[];
}

function previousId(list: Json[], id: string): string | null {
    const position = list.findIndex((item) => isObject(item) && item['id'] === id);
    const before = position > 0 ? list[position - 1] : null;
    return isObject(before) && typeof before['id'] === 'string' ? before['id'] : null;
}

function place(list: Json[], item: JsonObject, after: string | null): void {
    const position = after === null ? 0 : list.findIndex((each) => isObject(each) && each['id'] === after) + 1;
    list.splice(position === 0 && after !== null ? list.length : position, 0, item);
}

/**
 * The operation that takes this one back, as things are now (call it before apply()). `from` is the value it sets, so
 * the server can tell when somebody else changed the same thing in between.
 */
export function inverse(content: JsonObject, operation: Operation): Operation | null {
    switch (operation.type) {
        case 'set':
            return { type: 'set', path: operation.path, value: operation.from, from: operation.value };
        case 'move': {
            const list = valueAt(content, operation.path);
            return Array.isArray(list) ? { type: 'move', path: operation.path, id: operation.id, after: previousId(list, operation.id) } : null;
        }
        case 'insert':
            return { type: 'remove', path: operation.path, item: operation.item };
        case 'remove': {
            const list = valueAt(content, operation.path);
            const id = operation.item['id'];
            return Array.isArray(list) && typeof id === 'string' ? { type: 'insert', path: operation.path, item: operation.item, after: previousId(list, id) } : null;
        }
    }
}

/** Applies an operation to the editor's copy. */
export function apply(content: JsonObject, operation: Operation): void {
    if (operation.type === 'set') {
        let here: Json = content;
        operation.path.forEach((part, index) => {
            const last = index === operation.path.length - 1;
            if (Array.isArray(here)) {
                here = itemOf(here, part);
            } else if (isObject(here)) {
                if (last) {
                    if (operation.value === null || operation.value === '') delete here[part];
                    else here[part] = copy(operation.value);
                } else {
                    if (!isObject(here[part]) && !Array.isArray(here[part])) here[part] = {};
                    here = here[part] ?? null;
                }
            }
        });
        return;
    }

    const list = listAt(content, operation.path);
    if (list === null) return;
    const id = operation.type === 'move' ? operation.id : operation.item['id'];
    const position = list.findIndex((item) => isObject(item) && item['id'] === id);

    if (operation.type === 'insert') {
        if (position < 0) place(list, copy(operation.item), operation.after);
    } else if (operation.type === 'remove') {
        if (position >= 0) list.splice(position, 1);
    } else if (position >= 0 && operation.after !== operation.id) {
        const [item] = list.splice(position, 1);
        if (isObject(item)) place(list, item, operation.after);
    }
}

/** The key of the section a path is in: "hero" or the id of a section. */
export function sectionOf(path: Path): string | null {
    if (path[0] === 'hero') return 'hero';
    if (path[0] === 'sections' && path[1] !== undefined) return path[1];
    return null;
}

interface Found {
    field: FieldDescription | null;
    /** For a path that ends at a list item: its list and its place, counted from 1. */
    item?: { list: FieldDescription; place: number };
    /** For a part of a link or a picture. */
    part?: { of: FieldDescription; name: string };
    trail: string[];
}

/** Finds the definition of the field at a path, walking the definitions with the content, as the server does. */
export function find(boot: Boot, content: JsonObject, path: Path): Found | null {
    let fields: Record<string, FieldDescription> = boot.type.fields;
    let value: Json = content;
    const trail: string[] = [];

    for (let index = 0; index < path.length; index++) {
        const name = path[index] as string;
        const field = fields[name];
        if (!field) return null;
        const here: Json = isObject(value) ? (value[name] ?? null) : null;
        if (index === path.length - 1) return { field, trail };

        if (field.kind === 'section' && field.section) {
            fields = { ...field.section.fields, ...field.section.options };
            value = here;
            trail.splice(0, trail.length, field.section.label);
        } else if (field.kind === 'group' && field.fields) {
            fields = field.fields;
            value = here;
            trail.push(field.label);
        } else if (field.kind === 'list' || field.kind === 'sections') {
            const id = path[++index] as string;
            const items: Json[] = Array.isArray(here) ? here : [];
            const position = items.findIndex((each: Json) => isObject(each) && each['id'] === id);
            const item: Json | undefined = items[position];
            if (!isObject(item)) return null;
            if (field.kind === 'list') {
                const one = `${field.one ?? 'Item'} ${position + 1}`;
                if (index === path.length - 1) return { field: null, item: { list: field, place: position + 1 }, trail };
                fields = { ...field.item, hidden: { kind: 'toggle', label: 'Hidden from visitors' } };
                trail.push(one);
            } else {
                const type = boot.sections[typeof item['type'] === 'string' ? item['type'] : ''];
                if (!type) return null;
                if (index === path.length - 1) return { field: null, trail: [type.label] };
                fields = { ...type.fields, ...type.options, hidden: { kind: 'toggle', label: 'Hidden from visitors' } };
                trail.splice(0, trail.length, type.label);
            }
            value = item;
        } else if (field.kind === 'link' || field.kind === 'picture') {
            const part = path[++index];
            if (part === undefined || index !== path.length - 1) return null;
            return { field: null, part: { of: field, name: part }, trail: [...trail, field.label] };
        } else {
            return null;
        }
    }

    return null;
}

/** What the canvas needs to know about the field at a path. */
export function fieldInfo(boot: Boot, content: JsonObject, path: Path): FieldInfo | null {
    const found = find(boot, content, path);
    if (!found) return null;
    if (found.part) {
        return found.part.name === 'label'
            ? { kind: 'text', label: `Words of the ${found.part.of.label.toLowerCase()}`, max: 80, required: found.part.of.required ?? false }
            : { kind: found.part.name, label: found.part.of.label };
    }
    if (!found.field) return null;
    return { kind: found.field.kind, label: found.field.label, max: found.field.max, required: found.field.required ?? false };
}

export function listInfo(boot: Boot, content: JsonObject, path: Path): ListInfo | null {
    const found = find(boot, content, path);
    const list = valueAt(content, path);
    if (!found?.field || found.field.kind !== 'list' || !Array.isArray(list)) return null;
    return { one: found.field.one ?? 'Item', count: list.length };
}

/** A path in words, for the Publish window and the clash question: "Cards › Card 2 › Title". */
export function labelOf(boot: Boot, content: JsonObject, path: Path): string {
    const found = find(boot, content, path);
    if (!found) return 'This part of the page';
    const own = found.item ? `${found.item.list.one ?? 'Item'} ${found.item.place}` : found.part ? (found.part.name === 'label' ? 'Words' : found.part.name) : (found.field?.label ?? '');
    return [...found.trail, own].filter((part) => part !== '').join(' › ');
}
