<?php

namespace Tests\Support;

use App\Cms\Ids;
use App\Cms\Import\Prepared;
use App\Cms\Sections;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\Vacancy;

/**
 * A live page with one of the four forms, on a website with the prepared words (content/site-content.json), so that the
 * labels and messages are the real ones: "Please complete \"First name\".".
 */
final class Forms
{
    /** @var array<string, mixed>|null */
    private static ?array $wording = null;

    /** @return array<string, mixed> the words of the website as the import makes them */
    public static function wording(): array
    {
        if (self::$wording === null) {
            $content = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/content/site-content.json'), true);
            $prepared = new Prepared(fn (string $path): string => Ids::new(), fn (string $ref): string => Ids::new(), $content['certificates'], $content['logos']);
            self::$wording = $prepared->wording($content['wording']);
        }

        return self::$wording;
    }

    /**
     * The website, its words, who gets the forms, a service, certificates and an open role, and a live page with the
     * form.
     *
     * @param  array<string, mixed>  $section  more of the form section
     * @param  array<string, string>  $recipients
     */
    public static function page(string $type = 'contact', array $section = [], string $slug = 'contact', array $recipients = [
        'contact' => 'team@dbaas.test', 'quote' => 'team@dbaas.test', 'certificate' => 'team@dbaas.test', 'cv' => 'team@dbaas.test',
    ]): Document
    {
        Pages::siteParts();
        Pages::make('', live: true, content: self::wording(), kind: 'wording');
        Pages::document('recipients', $recipients);
        Pages::document('service', ['title' => 'Cloud computing', 'summary' => 'Clouds.'], 'cloud-computing');

        foreach ([['ISO 9001', 'Quality management', 'iso'], ['ISO 27001', 'Information security', 'iso'], ['Disability Confident', 'Employer', 'commitment']] as $at => [$title, $subtitle, $kind]) {
            $certificate = new Certificate(['status' => 'live', 'sort_order' => $at]);
            $certificate->fillContent(['title' => $title, 'subtitle' => $subtitle, 'kind' => $kind]);
            $certificate->save();
        }

        $vacancy = new Vacancy(['key' => 'bid-writer', 'status' => 'open']);
        $vacancy->fillContent(['title' => 'Bid Writer', 'department' => 'operations', 'summary' => 'What the role is.']);
        $vacancy->save();

        $content = Pages::content();
        $content['sections'][] = Sections::get('form')->create(['formType' => $type, 'title' => 'Write to us', 'submitLabel' => 'Send', ...$section]);

        return Pages::make($slug, live: true, content: $content);
    }

    /**
     * Answers to every required field of a form, and a few more.
     *
     * @return array<string, mixed>
     */
    public static function answers(string $type = 'contact'): array
    {
        return match ($type) {
            'quote' => [...self::answers(), 'phone' => '+44 1632 960123', 'company' => 'Acme Ltd', 'country' => 'United Kingdom', 'service' => 'Cloud computing'],
            'certificate-request' => [
                'fullName' => 'Ada Lovelace', 'email' => 'ada@example.com', 'organisation' => 'Acme Ltd', 'industry' => 'Information technology',
                'certificates' => ['ISO 9001 quality management'], 'delivery' => 'Email', 'confirmation' => '1',
            ],
            'cv' => ['fullName' => 'Ada Lovelace', 'email' => 'ada@example.com', 'role' => 'bid-writer'],
            default => [
                'firstName' => 'Ada', 'lastName' => 'Lovelace', 'email' => 'ada@example.com', 'serviceArea' => 'IT services',
                'message' => "Hello,\r\nWe need a new server.", 'consent' => '1',
            ],
        };
    }
}
