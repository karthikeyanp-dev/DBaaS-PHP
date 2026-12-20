<?php

namespace App\Console\Commands;

use App\Cms\GoLive;
use App\Cms\Ids;
use App\Cms\Import\Prepared;
use App\Media\MediaLibrary;
use App\Models\Document;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Phase 2's proof of the editor, on the developer computer only: the home page with its top, the "Core operational
 * principles" cards and the call to action from content/site-content.json, its cover picture and video in Pictures &
 * files, and the Contact and Get a quote pages with only their name, address and top, so the buttons go somewhere.
 *
 * It grows into Phase 3's import, and like the import it fills empty content tables only: it never overwrites anything
 * edited in the CMS.
 */
#[Signature('cms:proof-content')]
#[Description('Fills the empty local site with the home page of the prepared content (developer computer only)')]
class ProofContent extends Command
{
    /** The pages it makes, with the kinds of section each keeps. */
    private const array PAGES = ['home' => ['cardsGrid', 'cta'], 'contact' => [], 'get-quote' => []];

    public function handle(MediaLibrary $library, GoLive $goLive): int
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The proof content is for the developer computer only.');
        }
        if (Document::query()->withoutGlobalScopes()->exists()) {
            $this->components->error('The site has pages already. The proof content fills an empty site only.');

            return self::FAILURE;
        }

        $content = $this->read('content/site-content.json');
        $details = [];
        foreach ($this->read('content/media.json') as $file) {
            if (is_array($file) && is_string($file['file'] ?? null)) {
                $details[$file['file']] = $file;
            }
        }

        $ids = array_map(fn (): string => Ids::new(), self::PAGES);
        $files = [];
        $prepared = new Prepared(
            media: function (string $path) use (&$files, $details, $library): ?string {
                if (! isset($files[$path]) && is_file(base_path("assets/{$path}"))) {
                    $alt = $details[$path]['alt'] ?? '';
                    $files[$path] = $library->store(base_path("assets/{$path}"), basename($path), ['alt' => is_string($alt) ? $alt : ''])->media->id;
                }

                return $files[$path] ?? null;
            },
            document: fn (string $ref): ?string => str_starts_with($ref, 'page/') ? ($ids[substr($ref, 5)] ?? null) : null,
        );

        $versions = [];
        foreach (is_array($content['pages'] ?? null) ? $content['pages'] : [] as $page) {
            $slug = is_array($page) && is_string($page['slug'] ?? null) ? ($page['slug'] === '' ? 'home' : $page['slug']) : null;
            if ($slug === null || ! isset(self::PAGES[$slug])) {
                continue;
            }

            $document = new Document;
            $document->id = $ids[$slug];
            $document->kind = 'page';
            $document->draft_slug = $slug;
            $document->draft = $prepared->page($page, self::PAGES[$slug]);
            $document->save();
            $versions[$document->id] = 1;
        }

        $answer = $goLive->publish($versions, null, 'import');
        if (! $answer['published']) {
            $this->components->error('The proof content could not be published: '.json_encode($answer, JSON_UNESCAPED_SLASHES));

            return self::FAILURE;
        }

        $this->components->info(count($versions).' pages and '.count($files).' files are live. Open / to see the home page.');

        return self::SUCCESS;
    }

    /** @return array<array-key, mixed> */
    private function read(string $file): array
    {
        $decoded = json_decode((string) file_get_contents(base_path($file)), true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
