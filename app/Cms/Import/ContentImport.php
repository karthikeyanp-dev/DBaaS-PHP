<?php

namespace App\Cms\Import;

use App\Cms\Check;
use App\Cms\Documents;
use App\Cms\Entries;
use App\Cms\GoLive;
use App\Cms\Ids;
use App\Cms\PageCache;
use App\Media\MediaLibrary;
use App\Media\PrivateFiles;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\Logo;
use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills the empty CMS with the prepared content (BUILD-PLAN.md, Phase 3; content/README.md): the 42 documents with
 * their addresses in exact case, the company details, menu, words and recipients, the vacancies, certificates and
 * logos, every file of content/media.json, and the redirects. Everything is checked before anything is written, then
 * written in one transaction and published through GoLive, so each document starts with the version "What the website
 * started with" in its history.
 *
 * It fills empty content tables only and refuses otherwise: it never overwrites anything made or changed in the CMS.
 * A certificate's PDF goes to the private store, never to Pictures & files.
 */
final class ContentImport
{
    /** The tables that must be empty. */
    public const array TABLES = ['documents', 'vacancies', 'certificates', 'logos', 'media', 'redirects', 'private_files'];

    /** @var array<string, mixed> */
    private array $content = [];

    /** @var array<string, array<string, mixed>> path under assets/ => its line in media.json */
    private array $files = [];

    /** @var array<string, string> "page/contact" => id, for every document and list entry */
    private array $ids = [];

    /** @var array<string, string> path under assets/ => media id, once stored */
    private array $stored = [];

    public function __construct(
        private readonly MediaLibrary $library,
        private readonly PrivateFiles $privateFiles,
        private readonly GoLive $goLive,
    ) {}

    /**
     * @param  string  $folder  the folder with content/ and assets/, normally the release
     * @return array<string, int> what was made, by kind
     *
     * @throws RuntimeException with what stops it, in words for the person who runs it
     */
    public function run(string $folder): array
    {
        $this->refuseUnlessEmpty();
        $this->read($folder);
        $this->makeIds();

        // Everything is mapped and checked once with stand-in file ids before anything is written.
        $this->check($this->documents(fn (string $path): string => $this->stored[$path] ?? Ids::new()));

        $certificatePdfs = $this->certificatePdfs();

        $made = DB::transaction(function () use ($folder, $certificatePdfs): array {
            foreach ($this->files as $path => $details) {
                if (! in_array($path, $certificatePdfs, true)) {
                    $this->stored[$path] = $this->library->store("{$folder}/assets/{$path}", basename($path), [
                        'alt' => is_string($details['alt'] ?? null) ? $details['alt'] : '',
                    ])->media->id;
                }
            }

            $documents = $this->documents(fn (string $path): ?string => $this->stored[$path] ?? null);
            $entries = $this->writeEntries($folder);

            $versions = [];
            foreach ($documents as $made) {
                $document = new Document;
                $document->id = $made['id'];
                $document->kind = $made['kind'];
                $document->draft_slug = $made['slug'];
                $document->draft = $made['values'];
                $document->save();
                $versions[$document->id] = $document->draft_version;
            }

            $redirects = $this->writeRedirects();

            $answer = $this->goLive->publish($versions, null, 'import');
            if (! $answer['published']) {
                throw new RuntimeException('The prepared content could not be published: '.json_encode($answer['problems'] ?? $answer, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }

            return [
                'documents' => count($versions),
                ...$entries,
                'files' => count($this->stored),
                'privateFiles' => count($certificatePdfs),
                'redirects' => $redirects,
            ];
        }, attempts: 1);

        // GoLive emptied the page cache inside the transaction; empty it again now that the content is there for all.
        PageCache::empty();

        return $made;
    }

    private function refuseUnlessEmpty(): void
    {
        $filled = array_values(array_filter(self::TABLES, fn (string $table): bool => DB::table($table)->exists()));

        if ($filled !== []) {
            throw new RuntimeException('The content tables are not empty ('.implode(', ', $filled).'). The import fills an empty site only, so that it never overwrites anything made in the CMS.');
        }
    }

    private function read(string $folder): void
    {
        $this->content = $this->json("{$folder}/content/site-content.json");

        foreach ($this->json("{$folder}/content/media.json") as $line) {
            if (! is_array($line) || ! is_string($line['file'] ?? null)) {
                continue;
            }
            $path = "{$folder}/assets/{$line['file']}";
            if (! is_file($path)) {
                throw new RuntimeException("assets/{$line['file']} is missing. content/media.json lists it.");
            }
            if (is_string($line['sha256'] ?? null) && hash_file('sha256', $path) !== $line['sha256']) {
                throw new RuntimeException("assets/{$line['file']} is not the file content/media.json describes: it has changed.");
            }
            $this->files[$line['file']] = $line;
        }
    }

    /** @return array<array-key, mixed> */
    private function json(string $file): array
    {
        if (! is_file($file)) {
            throw new RuntimeException("{$file} is missing.");
        }
        $decoded = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    /** One id for every document and list entry, made before anything is mapped, so that `$ref`s find them. */
    private function makeIds(): void
    {
        foreach (['pages' => 'page', 'services' => 'service', 'policies' => 'policy', 'vacancies' => 'vacancy'] as $list => $kind) {
            foreach ($this->list($list) as $entry) {
                $this->ids["{$kind}/".self::slugOf($entry)] = Ids::new();
            }
        }
        foreach (['certificates' => 'certificate', 'logos' => 'logo'] as $list => $kind) {
            foreach ($this->list($list) as $entry) {
                $this->ids["{$kind}/".(is_string($entry['key'] ?? null) ? $entry['key'] : '')] = Ids::new();
            }
        }
        foreach (['site', 'menu', 'wording', 'recipients'] as $kind) {
            $this->ids[$kind] = Ids::new();
        }
    }

    /**
     * Every document with its id, kind, address and content.
     *
     * @param  \Closure(string): ?string  $media
     * @return list<array{id: string, kind: string, slug: ?string, values: array<string, mixed>}>
     */
    private function documents(\Closure $media): array
    {
        $prepared = $this->prepared($media);
        $documents = [];

        foreach (['pages' => 'page', 'services' => 'service', 'policies' => 'policy'] as $list => $kind) {
            foreach ($this->list($list) as $entry) {
                $slug = self::slugOf($entry);
                $documents[] = ['id' => $this->ids["{$kind}/{$slug}"], 'kind' => $kind, 'slug' => $slug, 'values' => $prepared->{$kind}($entry)];
            }
        }

        $site = (array) ($this->content['site'] ?? []);
        foreach ([
            'site' => $prepared->site($site),
            'menu' => $prepared->menu((array) ($this->content['menu'] ?? []), $site),
            'wording' => $prepared->wording((array) ($this->content['wording'] ?? [])),
            'recipients' => $prepared->recipients($site),
        ] as $kind => $values) {
            $documents[] = ['id' => $this->ids[$kind], 'kind' => $kind, 'slug' => null, 'values' => $values];
        }

        return $documents;
    }

    /** @param  \Closure(string): ?string  $media */
    private function prepared(\Closure $media): Prepared
    {
        return new Prepared(
            media: $media,
            document: fn (string $ref): ?string => $this->ids[$ref] ?? null,
            certificates: self::sorted($this->list('certificates')),
            logos: self::sorted($this->list('logos')),
        );
    }

    /**
     * Everything must be ready to publish, every `$ref` must find its document, and every addressed document needs an
     * address of its own.
     *
     * @param  list<array{id: string, kind: string, slug: ?string, values: array<string, mixed>}>  $documents
     */
    private function check(array $documents): void
    {
        $problems = [];
        $slugs = [];

        foreach ($documents as $document) {
            $type = Documents::get($document['kind']);
            $name = $document['kind'].($document['slug'] !== null ? " {$document['slug']}" : '');
            foreach ($type->check($document['values'], Check::Publish) as $problem) {
                $problems[] = "{$name}, {$problem->path}: {$problem->message}";
            }
            if ($type->hasAddress) {
                if ($document['slug'] === null || $document['slug'] === '' || isset($slugs[$document['slug']])) {
                    $problems[] = "{$name}: the address is empty or taken twice.";
                }
                $slugs[(string) $document['slug']] = true;
            }
        }

        $prepared = $this->prepared(fn (string $path): string => Ids::new());
        foreach (['vacancies' => 'vacancy', 'certificates' => 'certificate', 'logos' => 'logo'] as $list => $kind) {
            foreach ($this->list($list) as $entry) {
                foreach (Entries::get($kind)->check($prepared->{$kind}($entry), Check::Publish) as $problem) {
                    $problems[] = "{$kind} ".self::slugOf($entry).", {$problem->path}: {$problem->message}";
                }
            }
        }

        $missing = [];
        array_walk_recursive($this->content, function (mixed $value, string|int $key) use (&$missing): void {
            if ($key === '$ref' && is_string($value) && ! isset($this->ids[$value])) {
                $missing[] = $value;
            } elseif ($key === '$media' && is_string($value) && ! isset($this->files[$value])) {
                $missing[] = "assets/{$value}";
            }
        });
        foreach (array_unique($missing) as $what) {
            $problems[] = "{$what} is named but not there.";
        }
        foreach ($this->list('redirects') as $redirect) {
            if (! is_string($redirect['from'] ?? null) || ! str_starts_with($redirect['from'], '/') || isset($slugs[ltrim($redirect['from'], '/')])) {
                $problems[] = 'The redirect from '.json_encode($redirect['from'] ?? null).' would cover a page.';
            }
        }

        if ($problems !== []) {
            throw new RuntimeException("The prepared content is not ready:\n- ".implode("\n- ", $problems));
        }
    }

    /** @return list<string> the PDFs of the certificates, which go to the private store */
    private function certificatePdfs(): array
    {
        $paths = [];
        foreach ($this->list('certificates') as $certificate) {
            if (is_string($certificate['certificate']['$media'] ?? null)) {
                $paths[] = $certificate['certificate']['$media'];
            }
        }

        return $paths;
    }

    /**
     * The vacancies, certificates and logos, in the order of their lists. Vacancies keep their status; certificates and
     * logos are live.
     *
     * @return array{vacancies: int, certificates: int, logos: int}
     */
    private function writeEntries(string $folder): array
    {
        $prepared = $this->prepared(fn (string $path): ?string => $this->stored[$path] ?? null);
        $made = ['vacancies' => 0, 'certificates' => 0, 'logos' => 0];

        foreach (['vacancies' => Vacancy::class, 'certificates' => Certificate::class, 'logos' => Logo::class] as $list => $model) {
            foreach (self::sorted($this->list($list)) as $position => $entry) {
                $key = self::slugOf($entry);
                $row = new $model;
                $row->id = $this->ids[$model::KIND."/{$key}"];
                $row->sort_order = ($position + 1) * 10;
                $row->fillContent($prepared->{$model::KIND}($entry));

                if ($row instanceof Vacancy) {
                    $row->key = $key;
                    $row->status = in_array($entry['status'] ?? null, array_keys(Vacancy::STATUSES), true) ? (string) $entry['status'] : 'open';
                } else {
                    $row->status = 'live';
                }
                if ($row instanceof Certificate && is_string($pdf = $entry['certificate']['$media'] ?? null)) {
                    $row->certificate_file_id = $this->privateFiles->store("{$folder}/assets/{$pdf}", basename($pdf), 'certificate')->id;
                }

                $row->save();
                $made[$list]++;
            }
        }

        return $made;
    }

    /** The prepared 301s, each to its document, so it follows a later change of address. */
    private function writeRedirects(): int
    {
        $count = 0;
        foreach ($this->list('redirects') as $redirect) {
            $ref = is_array($redirect['to'] ?? null) ? ($redirect['to']['$ref'] ?? null) : null;
            DB::table('redirects')->insert([
                'from_slug' => ltrim((string) $redirect['from'], '/'),
                'document_id' => is_string($ref) ? $this->ids[$ref] : null,
                'target' => is_string($redirect['to'] ?? null) ? $redirect['to'] : null,
                'reason' => 'import',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $count++;
        }

        return $count;
    }

    /** @return list<array<string, mixed>> */
    private function list(string $name): array
    {
        return array_values(array_filter((array) ($this->content[$name] ?? []), is_array(...)));
    }

    /**
     * In the order of their sortOrder, as the earlier project showed them; the same order where it is equal.
     *
     * @param  list<array<string, mixed>>  $entries
     * @return list<array<string, mixed>>
     */
    private static function sorted(array $entries): array
    {
        $order = fn (array $entry): int => is_numeric($entry['sortOrder'] ?? null) ? (int) $entry['sortOrder'] : 100;
        usort($entries, fn (array $a, array $b): int => $order($a) <=> $order($b));

        return $entries;
    }

    /** @param  array<string, mixed>  $entry */
    private static function slugOf(array $entry): string
    {
        $slug = $entry['slug'] ?? $entry['key'] ?? '';

        return $slug === '' ? Document::HOME : (string) $slug;
    }
}
