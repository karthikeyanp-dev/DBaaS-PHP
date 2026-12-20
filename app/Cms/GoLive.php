<?php

namespace App\Cms;

use App\Models\Certificate;
use App\Models\Document;
use App\Models\User;
use App\Models\Vacancy;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The one way to change what visitors see (BUILD-PLAN.md, architecture 5; CLAUDE.md, "Architecture rules"). In one
 * transaction: the change and its revision, 301s for changed addresses, and the search index rebuilt in full. After the
 * commit the whole page cache is emptied. At this size (about 60 search rows, about 40 cached pages) that is simpler than
 * working out what is affected, and always right.
 *
 * Publish takes the draft versions the Publish window showed and publishes only when every document is still at that
 * version, so nobody publishes a change they have not seen.
 */
final class GoLive
{
    /**
     * Runs a change that visitors will see, then does what every such change needs.
     *
     * @template T
     *
     * @param  Closure(): T  $change  writes the change and its revision
     * @return T
     */
    public function run(Closure $change): mixed
    {
        $result = DB::transaction(function () use ($change): mixed {
            $result = $change();
            $this->rebuildSearch();

            return $result;
        });

        PageCache::empty();

        return $result;
    }

    /**
     * Publishes drafts as the Publish window showed them.
     *
     * @param  array<string, int>  $versions  document id => the draft version that was shown
     * @param  User|null  $by  null for the import
     * @param  string  $reason  publish, or import for prepared content
     * @return array{published: bool, stale?: list<string>, problems?: array<string, list<array{path: string, message: string}>>, documents?: array<string, array{version: int, isPublished: true}>, milliseconds: int}
     */
    public function publish(array $versions, ?User $by, string $reason = 'publish'): array
    {
        $started = hrtime(true);
        $milliseconds = fn (): int => (int) round((hrtime(true) - $started) / 1_000_000);

        try {
            $documents = $this->run(function () use ($versions, $by, $reason): array {
                $documents = Document::query()->whereKey(array_keys($versions))->whereNull('deleted_at')
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                $stale = array_values(array_filter(
                    array_keys($versions),
                    fn (string $id): bool => ($documents[$id] ?? null)?->draft_version !== $versions[$id],
                ));
                if ($stale !== []) {
                    throw new PublishRefused(['stale' => $stale]);
                }

                $problems = [];
                foreach ($documents as $document) {
                    $found = self::problemsOf($document);
                    if ($found !== []) {
                        $problems[$document->id] = array_map(fn (Problem $problem): array => ['path' => $problem->path, 'message' => $problem->message], $found);
                    }
                }
                if ($problems !== []) {
                    throw new PublishRefused(['problems' => $problems]);
                }

                $published = [];
                foreach ($documents as $document) {
                    $this->publishOne($document, $by, $reason);
                    $published[$document->id] = ['version' => $document->draft_version, 'isPublished' => true];
                }

                return $published;
            });
        } catch (PublishRefused $refused) {
            // Nothing was written, so neither search nor the cache changes.
            return ['published' => false, ...$refused->answer, 'milliseconds' => $milliseconds()];
        }

        return ['published' => true, 'documents' => $documents, 'milliseconds' => $milliseconds()];
    }

    /**
     * What stops a draft from going live. Besides what is missing: every picture and file the draft points at must be in
     * Pictures & files and of a kind its place takes, however it got there, or a picture would vanish from the live page.
     * The Publish window lists the same problems (EditorController::changes), so it never offers what Publish refuses.
     *
     * @return list<Problem>
     */
    public static function problemsOf(Document $document): array
    {
        $type = $document->type();

        return [
            ...$type->check($document->draft, Check::Publish),
            ...FileReferences::problems(FileReferences::in($type, $document->draft), FileReferences::kindsOf(...)),
        ];
    }

    private function publishOne(Document $document, ?User $by, string $reason): void
    {
        $before = $document->live_slug;
        $after = $document->draft_slug;

        if ($before !== null && $after !== null && $before !== $after) {
            // The old address answers with one 301 to the page, wherever it goes later; never a chain.
            DB::table('redirects')->updateOrInsert(
                ['from_slug' => $before],
                ['document_id' => $document->id, 'target' => null, 'reason' => 'address', 'created_by' => $by?->id, 'created_at' => now(), 'updated_at' => now()],
            );
        }
        if ($after !== null) {
            // An address that becomes live again is the page's, not a redirect's.
            DB::table('redirects')->where('from_slug', $after)->delete();
        }

        $document->live_slug = $after;
        $document->published = $document->draft;
        $document->published_version = $document->draft_version;
        $document->published_by = $by?->id;
        $document->published_at = now();
        $document->save();

        DB::table('revisions')->insert([
            'document_id' => $document->id,
            'kind' => $document->kind,
            'reason' => $reason,
            'slug' => $after,
            'title' => $document->title(),
            'content' => JsonContent::encode($document->draft),
            'draft_version' => $document->draft_version,
            'created_by' => $by?->id,
            'created_at' => now(),
        ]);
    }

    /** Every live document, from what is published: the whole index is written again each time. */
    private function rebuildSearch(): void
    {
        DB::table('search_index')->delete();

        $rows = [];
        // Open roles whatever their closing date (search leaves out a closed one when it searches) and shown certificates.
        $vacancies = array_values(Vacancy::query()->shown()->get()->all());
        $certificates = Certificate::query()->shown()->get()->keyBy('id')->all();
        foreach (Document::query()->live()->get() as $document) {
            $published = $document->published ?? [];
            $type = $document->type();
            if (! $type->hasAddress || $document->live_slug === null) {
                continue;
            }

            $seo = is_array($published['seo'] ?? null) ? $published['seo'] : [];
            $hero = is_array($published['hero'] ?? null) ? $published['hero'] : [];
            $rows[] = [
                'document_id' => $document->id,
                'kind' => $document->kind,
                'slug' => $document->live_slug,
                'title' => mb_substr(is_string($published['title'] ?? null) ? $published['title'] : '', 0, 200),
                'description' => is_string($seo['description'] ?? null) && $seo['description'] !== ''
                    ? $seo['description']
                    : (is_string($hero['lead'] ?? null) ? $hero['lead'] : ''),
                'body' => SearchText::of($type, $published),
                'closes_on' => null,
            ];

            foreach (self::shownOn($published, $vacancies, $certificates) as $entry) {
                $rows[] = [
                    'document_id' => $document->id,
                    'kind' => $entry['kind'],
                    'slug' => $document->live_slug,
                    'title' => mb_substr($entry['title'], 0, 200),
                    'description' => '',
                    'body' => $entry['body'],
                    'closes_on' => $entry['closes'],
                ];
            }
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('search_index')->insert($chunk);
        }
    }

    /**
     * The vacancies and certificates a page shows, each with the words visitors read on the page: every open role for a
     * job board, the chosen certificates that are shown for a certificate grid. Hidden sections show nothing.
     *
     * @param  array<array-key, mixed>  $content
     * @param  list<Vacancy>  $vacancies
     * @param  array<string, Certificate>  $certificates
     * @return list<array{kind: string, title: string, body: string, closes: string|null}>
     */
    private static function shownOn(array $content, array $vacancies, array $certificates): array
    {
        $roles = false;
        $chosen = [];
        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (! is_array($section) || ($section['hidden'] ?? false) === true) {
                continue;
            }
            $roles = $roles || ($section['type'] ?? null) === 'jobBoard';
            if (($section['type'] ?? null) === 'certificationGrid' && is_array($section['certificates'] ?? null)) {
                $chosen = [...$chosen, ...array_filter($section['certificates'], is_string(...))];
            }
        }

        $entries = [];
        foreach ($roles ? $vacancies : [] as $vacancy) {
            $entries[] = [
                'kind' => Vacancy::KIND,
                'title' => $vacancy->title,
                'body' => SearchText::ofEntry(Vacancy::type()->all(), $vacancy->content()),
                'closes' => $vacancy->closing_date,
            ];
        }
        foreach (array_unique($chosen) as $id) {
            $certificate = $certificates[$id] ?? null;
            if ($certificate !== null) {
                $name = trim($certificate->title.' '.$certificate->subtitle);
                $entries[] = [
                    'kind' => Certificate::KIND,
                    'title' => $name,
                    'body' => SearchText::sentences([$name, (string) $certificate->summary]),
                    'closes' => null,
                ];
            }
        }

        return $entries;
    }
}
