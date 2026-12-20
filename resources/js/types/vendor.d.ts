// Alpine.js and SortableJS ship no TypeScript types. The editor declares the few parts it uses, instead of adding
// @types packages that are not in the plan's table (docs/decisions.md, 20 Dec 2026).

declare module 'alpinejs' {
    interface Alpine {
        data(name: string, callback: () => object): void;
        start(): void;
    }
    const Alpine: Alpine;
    export default Alpine;
}

declare module 'sortablejs' {
    interface SortableEvent {
        item: HTMLElement;
        oldIndex?: number;
        newIndex?: number;
    }
    interface Options {
        handle?: string;
        draggable?: string;
        animation?: number;
        ghostClass?: string;
        chosenClass?: string;
        dragClass?: string;
        forceFallback?: boolean;
        fallbackOnBody?: boolean;
        onStart?: (event: SortableEvent) => void;
        onEnd?: (event: SortableEvent) => void;
    }
    export default class Sortable {
        constructor(element: HTMLElement, options?: Options);
        static create(element: HTMLElement, options?: Options): Sortable;
        destroy(): void;
    }
}
