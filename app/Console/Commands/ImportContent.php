<?php

namespace App\Console\Commands;

use App\Cms\Import\ContentImport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Fills the empty CMS with the prepared content of content/ and assets/ (App\Cms\Import\ContentImport). It refuses a
 * site that has content already, so running it twice changes nothing.
 */
#[Signature('content:import {--from= : The folder with content/ and assets/ (the release by default)}')]
#[Description('Fills the empty CMS with the prepared content: pages, services, policies, lists, files and redirects')]
class ImportContent extends Command
{
    public function handle(ContentImport $import): int
    {
        $from = $this->option('from');
        $folder = is_string($from) && $from !== '' ? rtrim($from, '/') : base_path();

        try {
            $made = $import->run($folder);
        } catch (RuntimeException $refused) {
            $this->components->error($refused->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'The website is live: %d documents, %d vacancies, %d certificates, %d logos, %d files in Pictures & files, %d in the private store and %d redirects.',
            $made['documents'], $made['vacancies'], $made['certificates'], $made['logos'], $made['files'], $made['privateFiles'], $made['redirects'],
        ));

        return self::SUCCESS;
    }
}
