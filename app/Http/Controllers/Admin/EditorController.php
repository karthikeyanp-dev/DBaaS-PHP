<?php

namespace App\Http\Controllers\Admin;

use App\Cms\Changes;
use App\Cms\Check;
use App\Cms\Draw;
use App\Cms\GoLive;
use App\Cms\Icons;
use App\Cms\Ids;
use App\Cms\Problem;
use App\Cms\SaveDraft;
use App\Cms\Sections;
use App\Http\Controllers\Controller;
use App\Media\Detected;
use App\Media\FileKind;
use App\Media\MediaLibrary;
use App\Media\PictureData;
use App\Media\RefusedFile;
use App\Models\Document;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * The editor (BUILD-PLAN.md, architecture 2 and 3): its own page at /admin/editor?page=<address>, the page itself drawn
 * from the draft in an iframe (the canvas), and the JSON addresses it saves, publishes and fetches pictures with. Every
 * one checks the person's role on the document here, besides the sign-in checks of the admin middleware.
 */
final class EditorController extends Controller
{
    /** The editor of a page; without an address, the home page. */
    public function show(Request $request): View
    {
        $slug = $request->query('page', 'home');
        // The shape of an address only: "home" is reserved for visitors, but it is the address of the home page here.
        if (! is_string($slug) || preg_match('/^[A-Za-z0-9][A-Za-z0-9-]{0,199}$/', $slug) !== 1) {
            abort(404);
        }

        $document = Document::query()->where('kind', 'page')->whereNull('deleted_at')
            ->where(fn (Builder $query) => $query->where('draft_slug', $slug)->orWhere('live_slug', $slug))
            ->orderByRaw('draft_slug = ? desc', [$slug])->first() ?? abort(404);
        Gate::authorize('update', $document);

        return view('editor.shell', [
            'document' => $document,
            'boot' => [
                'document' => $this->summary($document),
                'content' => $document->draft,
                'type' => $document->type()->describe(),
                'sections' => array_map(fn ($section) => $section->describe(), Sections::all()),
                // The interface icons of the bars the editor adds to the page.
                'icons' => ['menu' => Icons::svg('menu'), 'arrow-right' => Icons::svg('arrow-right')],
                'urls' => [
                    'canvas' => route('admin.editor.canvas', ['doc' => $document->id]),
                    'save' => route('admin.editor.save'),
                    'publish' => route('admin.editor.publish'),
                    'changes' => route('admin.editor.changes', ['doc' => $document->id]),
                    'pictures' => route('admin.editor.pictures'),
                    'upload' => route('admin.editor.upload'),
                    'admin' => url('/admin'),
                ],
            ],
        ]);
    }

    /** The page as the editor shows it: drawn from the draft, with the marks the editor finds its parts by. */
    public function canvas(Request $request): Response
    {
        $document = $this->document($request->query('doc'));
        Gate::authorize('view', $document);

        return response(Draw::page($document, ['document' => $document->id]))
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * A batch of operations (App\Cms\SaveDraft), and the HTML of the sections the editor asks for ("draw") or, when
     * somebody else saved in between, of every section, so the editor can swap in what changed.
     */
    public function save(Request $request): JsonResponse
    {
        $input = $request->validate([
            'doc' => ['required', 'string'],
            'batch' => ['required', 'string', 'max:40'],
            'base' => ['required', 'integer', 'min:1'],
            'operations' => ['present', 'array'],
            'draw' => ['sometimes', 'array', 'max:50'],
            'draw.*' => ['string', 'max:30'],
        ]);
        $document = $this->document($input['doc']);
        Gate::authorize('update', $document);

        /** @var User $user */
        $user = $request->user();
        try {
            $answer = app(SaveDraft::class)->save($document->id, $user, $input['batch'], (int) $input['base'], array_values($input['operations']));
        } catch (InvalidArgumentException $problem) {
            return response()->json(['message' => $problem->getMessage()], 422);
        }

        $document->refresh();
        $keys = isset($answer['latest']) ? ['hero', ...$this->sectionIds($document)] : ($input['draw'] ?? []);
        $html = [];
        foreach (array_unique($keys) as $key) {
            if ($key === 'hero' || Ids::isValid($key)) {
                $html[$key] = Draw::section($document, $key, ['document' => $document->id]);
            }
        }

        return response()->json([...$answer, 'html' => $html, 'order' => $this->sectionIds($document)]);
    }

    /** Publishes the drafts at the versions the Publish window showed (App\Cms\GoLive). */
    public function publish(Request $request, GoLive $goLive): JsonResponse
    {
        $input = $request->validate([
            'versions' => ['required', 'array', 'min:1', 'max:100'],
            'versions.*' => ['integer', 'min:1'],
        ]);

        $versions = [];
        foreach ($input['versions'] as $id => $version) {
            $document = $this->document($id);
            Gate::authorize('publish', $document);
            $versions[$document->id] = (int) $version;
        }

        /** @var User $user */
        $user = $request->user();

        return response()->json($goLive->publish($versions, $user));
    }

    /**
     * What the Publish window shows: every page whose draft is not what visitors see, this one first, with what changed
     * and what has to be done before it can go live.
     */
    public function changes(Request $request): JsonResponse
    {
        $current = $this->document($request->query('doc'));
        Gate::authorize('view', $current);

        $documents = Document::query()->whereNull('deleted_at')
            ->where(fn (Builder $query) => $query->whereNull('published_version')->orWhereColumn('draft_version', '!=', 'published_version'))
            ->orderBy('draft_slug')->get()
            ->filter(fn (Document $document): bool => ! $document->isPublished() && Gate::allows('publish', $document))
            ->sortBy(fn (Document $document): int => $document->id === $current->id ? 0 : 1)
            ->values();

        return response()->json([
            'documents' => $documents->map(fn (Document $document): array => [
                ...$this->summary($document),
                'thisPage' => $document->id === $current->id,
                'changes' => Changes::between($document->type(), $document->published, $document->draft),
                'problems' => array_map(
                    fn (Problem $problem): array => ['path' => $problem->path, 'message' => $problem->message],
                    $document->type()->check($document->draft, Check::Publish),
                ),
            ])->all(),
        ]);
    }

    /** The pictures of Pictures & files for the picture window, newest first. */
    public function pictures(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Media::class);
        $search = trim((string) $request->query('q', ''));

        $pictures = Media::query()->with('current')->where('kind', Detected::PICTURE)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('alt', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->latest()->limit(60)->get();

        return response()->json(['pictures' => $pictures->map($this->picture(...))->filter()->values()->all()]);
    }

    /** A new picture from the person's computer, into Pictures & files (App\Media\MediaLibrary judges it). */
    public function upload(Request $request, MediaLibrary $library): JsonResponse
    {
        Gate::authorize('create', Media::class);
        $request->validate(['file' => ['required', 'file'], 'alt' => ['nullable', 'string', 'max:300']]);
        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return response()->json(['message' => 'The file did not arrive. Try again.'], 422);
        }

        /** @var User $user */
        $user = $request->user();
        try {
            if (FileKind::detect((string) $file->getRealPath())->kind !== Detected::PICTURE) {
                return response()->json(['message' => 'Choose a picture: a JPEG, PNG, WebP, AVIF or GIF file.'], 422);
            }
            $stored = $library->store((string) $file->getRealPath(), $file->getClientOriginalName(), ['alt' => (string) $request->input('alt', '')], $user);
        } catch (RefusedFile $refused) {
            return response()->json(['message' => $refused->getMessage()], 422);
        }

        return response()->json(['picture' => $this->picture($stored->media->load('current'))]);
    }

    private function document(mixed $id): Document
    {
        if (! is_string($id) || ! Ids::isValid($id)) {
            abort(404);
        }

        return Document::query()->whereKey($id)->whereNull('deleted_at')->first() ?? abort(404);
    }

    /** @return array<string, mixed> */
    private function summary(Document $document): array
    {
        $title = $document->draft['title'] ?? null;
        $slug = $document->live_slug ?? $document->draft_slug;

        return [
            'id' => $document->id,
            'kind' => $document->kind,
            'title' => is_string($title) && $title !== '' ? $title : $document->draft_slug,
            'version' => $document->draft_version,
            'isPublished' => $document->isPublished(),
            'live' => $document->live_slug !== null ? ($slug === Document::HOME ? url('/') : url('/'.$slug)) : null,
        ];
    }

    /** @return list<string> */
    private function sectionIds(Document $document): array
    {
        $ids = [];
        foreach (is_array($document->draft['sections'] ?? null) ? $document->draft['sections'] : [] as $section) {
            if (is_array($section) && is_string($section['id'] ?? null)) {
                $ids[] = $section['id'];
            }
        }

        return $ids;
    }

    /** @return array<string, mixed>|null */
    private function picture(Media $media): ?array
    {
        $data = PictureData::of($media);
        if ($data === null) {
            return null;
        }

        $smallest = $data['srcset'][0]['url'] ?? $data['src'];
        foreach ($data['srcset'] as $width) {
            if ($width['width'] >= 320) {
                $smallest = $width['url'];
                break;
            }
        }

        return ['id' => $media->id, 'name' => $media->name, 'alt' => $media->alt, 'src' => $smallest, 'width' => $data['width'], 'height' => $data['height']];
    }
}
