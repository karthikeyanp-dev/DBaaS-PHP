<?php

namespace Tests\Support;

use App\Forms\FormFile;
use App\Media\PrivateFiles;
use App\Models\Delivery;
use App\Models\Submission;
use Illuminate\Support\Facades\File;

/** Enquiries as the forms leave them, for the admin screens' tests. Use MediaFiles::useTemporaryFolders() first. */
final class Enquiries
{
    public static function cv(string $bytes = ''): Submission
    {
        $path = tempnam(sys_get_temp_dir(), 'cv');
        File::put($path, $bytes === '' ? FormFiles::pdf() : $bytes);
        $file = (new PrivateFiles)->storeForm($path, 'Ada Lovelace CV.pdf', 'cv', 'pdf');
        File::delete($path);

        return self::make('cv', [
            ['field' => 'fullName', 'label' => 'Full name', 'value' => 'Ada Lovelace'],
            ['field' => 'email', 'label' => 'Email', 'value' => 'ada@example.com'],
        ], file: $file->id);
    }

    /**
     * @param  list<array{field: string, label: string, value: string|list<string>}>  $answers
     * @param  list<string>  $states  of its deliveries, team first
     */
    public static function make(string $kind = 'contact', array $answers = [], ?string $file = null, array $states = [Delivery::SENT, Delivery::SENT]): Submission
    {
        $submission = Submission::query()->create([
            'kind' => $kind,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'answers' => $answers === [] ? [
                ['field' => 'firstName', 'label' => 'First name', 'value' => 'Ada'],
                ['field' => 'message', 'label' => 'Tell us about your project', 'value' => "A new server.\n<b>Soon</b>, please."],
                ['field' => 'services', 'label' => 'Services', 'value' => ['Cloud computing', 'Databases']],
            ] : $answers,
            'ticked_words' => 'I agree to be contacted.',
            'ticked_means' => 'consent',
            'private_file_id' => $file,
            'page' => '/contact',
        ]);

        foreach ($states as $at => $state) {
            $submission->deliveries()->create([
                'recipient' => $at === 0 ? 'team' : 'visitor',
                'to_address' => $at === 0 ? 'team@dbaasltd.test' : 'ada@example.com',
                'state' => $state,
                'tries' => $state === Delivery::WAITING ? 0 : ($state === Delivery::FAILED ? 12 : 1),
                'last_error' => $state === Delivery::FAILED ? 'TransportException 0' : null,
                'sent_at' => $state === Delivery::SENT ? now() : null,
            ]);
        }

        return $submission;
    }

    /** The bytes on disk of an enquiry's file. */
    public static function bytesOf(Submission $submission): string
    {
        $file = $submission->file;
        assert($file !== null);

        return (string) file_get_contents(PrivateFiles::pathOf($file));
    }

    public static function pdfType(): string
    {
        return FormFile::TYPES['pdf'];
    }
}
