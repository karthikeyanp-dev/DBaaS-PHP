{{--
    The editor (App\Http\Controllers\Admin\EditorController::show): a bar, the page drawn from the draft in an iframe (the
    canvas), and the editor's windows. resources/js/editor.ts runs it, with what it needs to start in #cms-boot. It uses
    the admin sign-in but not Filament's layout, and needs a screen at least 1001 px wide.

    $document: the page. $boot: the editor's starting data.
--}}
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Editing {{ $boot['document']['title'] }}</title>
    @vite(['resources/css/editor.css', 'resources/js/editor.ts'])
    <script type="application/json" id="cms-boot">@json($boot)</script>
</head>
<body class="h-screen overflow-hidden bg-tint">

<div class="hidden p-24 max-1000:block">
    <h1 class="mb-12 text-24 font-bold">This screen is too narrow for the editor</h1>
    <p class="mb-16">The editor needs a screen at least 1,001 pixels wide. Open this page on a computer or a large tablet.</p>
    <a href="{{ url('/admin') }}" class="font-semibold text-brand">Back to the admin pages</a>
</div>

<div x-data="editor" class="flex h-full flex-col max-1000:hidden">
    <header class="flex items-center gap-12 bg-deep px-16 py-10 text-white">
        <a href="{{ url('/admin') }}" class="rounded-full px-12 py-6 text-14 font-semibold text-on-dark hover:bg-deep-card hover:text-white">Admin</a>
        <div class="min-w-0 flex-1">
            <p class="truncate text-16 font-semibold">{{ $boot['document']['title'] }}</p>
            <p class="text-14 text-on-dark-2" role="status" data-testid="save-status" x-text="statusText"></p>
        </div>

        <div class="flex items-center gap-4 rounded-full border border-deep-line p-4" role="group" aria-label="Width of the page">
            <template x-for="(name, key) in widths" :key="key">
                <button type="button" class="rounded-full px-12 py-4 text-14 font-semibold text-on-dark hover:text-white"
                    :class="width === key && 'bg-deep-card text-white'" :aria-pressed="width === key" x-text="name" @click="width = key"></button>
            </template>
        </div>

        <button type="button" class="rounded-full border border-deep-outline px-16 py-6 text-14 font-semibold disabled:opacity-40"
            :disabled="!canUndo" @click="undo()">Undo</button>
        <button type="button" class="rounded-full border border-deep-outline px-16 py-6 text-14 font-semibold disabled:opacity-40"
            :disabled="!canRedo" @click="redo()">Redo</button>
        <a x-show="live" :href="live" target="_blank" rel="noopener" class="rounded-full px-12 py-6 text-14 font-semibold text-lilac hover:text-white">See it live</a>
        <button type="button" class="rounded-full bg-brand px-20 py-8 text-14 font-semibold hover:bg-brand-hover" @click="openPublish()">Publish</button>
    </header>

    <p role="alert" x-cloak x-show="trouble" x-text="trouble" class="bg-error px-16 py-8 text-14 font-semibold text-white"></p>

    <div class="flex min-h-0 flex-1 justify-center overflow-auto">
        <iframe x-ref="canvas" title="The page you are editing" class="h-full border-0 bg-white"
            :style="`width: ${width === 'computer' ? '100%' : width === 'tablet' ? '768px' : '390px'}`"></iframe>
    </div>

    <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>

    {{-- Two people changed the same thing. It needs an answer, so Escape does not close it. --}}
    <dialog x-ref="clash" aria-labelledby="clash-title" class="m-auto w-full max-w-640 rounded-card p-28" @cancel.prevent>
        <template x-if="clash">
            <div>
                <h2 id="clash-title" class="mb-12 text-24 font-bold">Somebody else changed this at the same time</h2>
                <p class="mb-16" x-text="clash.label"></p>
                <template x-if="clash.kind === 'changed'">
                    <div class="mb-20 grid gap-12">
                        <div class="rounded-12 border border-line p-14">
                            <p class="text-14 font-semibold text-muted">Yours</p>
                            <p class="text-ink" x-text="clash.mine"></p>
                        </div>
                        <div class="rounded-12 border border-line p-14">
                            <p class="text-14 font-semibold text-muted">Theirs, saved already</p>
                            <p class="text-ink" x-text="clash.theirs"></p>
                        </div>
                    </div>
                </template>
                <template x-if="clash.kind !== 'changed'">
                    <p class="mb-20 text-ink" x-text="clash.message"></p>
                </template>
                <div class="flex flex-wrap justify-end gap-12">
                    <template x-if="clash.kind === 'changed'">
                        <button type="button" class="rounded-full border border-outline px-20 py-10 font-semibold text-deep" @click="answerClash(false)">Keep theirs</button>
                    </template>
                    <template x-if="clash.kind === 'changed'">
                        <button type="button" class="rounded-full bg-brand px-20 py-10 font-semibold text-white" @click="answerClash(true)">Use mine</button>
                    </template>
                    <template x-if="clash.kind !== 'changed'">
                        <button type="button" class="rounded-full bg-brand px-20 py-10 font-semibold text-white" @click="answerClash(false)">I understand</button>
                    </template>
                </div>
            </div>
        </template>
    </dialog>

    {{-- What will go live, and what has to be done first. --}}
    <dialog x-ref="publish" aria-labelledby="publish-title" class="m-auto w-full max-w-720 rounded-card p-28" @close="publishing.open = false">
        <h2 id="publish-title" class="mb-8 text-24 font-bold">Publish this page</h2>
        <p class="mb-16 text-14" x-show="publishing.loading">Looking at what changed…</p>
        <p class="mb-16 rounded-12 bg-tint p-12 text-14 text-ink" x-show="publishing.note" x-text="publishing.note"></p>
        <p class="mb-16" x-show="!publishing.loading && publishing.documents.length === 0">Everything is live already. There is nothing to publish.</p>

        <div class="grid max-h-[60vh] gap-16 overflow-auto">
            <template x-for="document in publishing.documents" :key="document.id">
                <section class="rounded-16 border border-line p-16">
                    <label class="mb-8 flex items-center gap-10 font-semibold text-ink">
                        <input type="checkbox" class="size-18" x-model="publishing.ticked[document.id]">
                        <span x-text="document.title + (document.thisPage ? ' (this page)' : '')"></span>
                    </label>
                    <ul class="grid gap-4 text-14">
                        <template x-for="change in document.changes">
                            <li class="flex items-center justify-between gap-12">
                                <span x-text="change.label"></span>
                                <button type="button" x-show="document.thisPage && change.path" class="shrink-0 text-14 font-semibold text-brand" @click="showMe(change.path)">Show me</button>
                            </li>
                        </template>
                    </ul>
                    <template x-if="document.problems.length > 0">
                        <div class="mt-12 rounded-12 border border-error p-12">
                            <p class="mb-4 text-14 font-semibold text-error">Before this can go live:</p>
                            <ul class="grid gap-4 text-14">
                                <template x-for="problem in document.problems">
                                    <li class="flex items-center justify-between gap-12">
                                        <span><span class="font-semibold" x-text="labelOf(problem.path)"></span>: <span x-text="problem.message"></span></span>
                                        <button type="button" x-show="document.thisPage" class="shrink-0 text-14 font-semibold text-brand" @click="showMe(problem.path)">Show me</button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </section>
            </template>
        </div>

        <div class="mt-20 flex justify-end gap-12">
            <button type="button" class="rounded-full border border-outline px-20 py-10 font-semibold text-deep" @click="$refs.publish.close()">Not now</button>
            <button type="button" class="rounded-full bg-brand px-20 py-10 font-semibold text-white disabled:opacity-40" :disabled="!canPublish" @click="publishNow()">Publish now</button>
        </div>
    </dialog>

    <dialog x-ref="published" aria-labelledby="published-title" class="m-auto w-full max-w-640 rounded-card p-28">
        <h2 id="published-title" class="mb-8 text-24 font-bold">Published</h2>
        <p class="mb-20" x-text="publishedText"></p>
        <div class="flex justify-end gap-12">
            <a x-show="live" :href="live" target="_blank" rel="noopener" class="rounded-full border border-outline px-20 py-10 font-semibold text-deep">See it live</a>
            <button type="button" class="rounded-full bg-brand px-20 py-10 font-semibold text-white" @click="$refs.published.close()">Back to editing</button>
        </div>
    </dialog>

    {{-- Replace a picture: one of Pictures & files, or a new one from the computer. --}}
    <dialog x-ref="picture" aria-labelledby="picture-title" class="m-auto w-full max-w-video rounded-card p-28" @close="picking.path = null">
        <div class="mb-16 flex items-start justify-between gap-12">
            <div>
                <h2 id="picture-title" class="text-24 font-bold">Choose a picture</h2>
                <p class="text-14" x-text="picking.label"></p>
            </div>
            <button type="button" class="rounded-full border border-line px-16 py-6 text-14 font-semibold" @click="$refs.picture.close()">Close</button>
        </div>
        <div class="mb-16 flex flex-wrap items-center gap-12">
            <label class="flex flex-1 items-center gap-8 text-14 font-semibold text-ink">
                Search
                <input type="search" class="flex-1 rounded-12 border border-field-line px-12 py-8 font-normal" x-model.debounce.400ms="picking.search" @input.debounce.400ms="loadPictures()">
            </label>
            <label class="cursor-pointer rounded-full bg-brand px-20 py-10 text-14 font-semibold text-white">
                Add a picture from your computer
                <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" @change="upload($event)">
            </label>
        </div>
        <p class="mb-12 text-14" x-show="picking.loading">Loading the pictures…</p>
        <p class="mb-12 text-14" x-show="picking.uploading">Adding the picture to Pictures &amp; files…</p>
        <p class="mb-12 text-14 font-semibold text-error" role="alert" x-show="picking.message" x-text="picking.message"></p>
        <ul class="grid max-h-[55vh] grid-cols-4 gap-12 overflow-auto">
            <template x-for="picture in picking.pictures" :key="picture.id">
                <li>
                    <button type="button" class="block w-full overflow-hidden rounded-12 border border-line text-left hover:border-brand" @click="choosePicture(picture)">
                        <img :src="picture.src" alt="" class="aspect-4/3 w-full bg-slot object-cover">
                        <span class="block truncate px-8 py-6 text-14" x-text="picture.name"></span>
                    </button>
                </li>
            </template>
        </ul>
    </dialog>
</div>
</body>
</html>
