<?php

use App\Models\Delivery;
use App\Models\PrivateFile;
use App\Models\Submission;
use App\Models\Vacancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Tests\Support\FormFiles;
use Tests\Support\Forms;
use Tests\Support\MediaFiles;

// A form is sent to the page that shows it and checked on the server, in this order: the origin, the trap, every
// field and the file at once, the rate limit, Turnstile; then it is saved with its emails (BUILD-PLAN.md, Phase 4).

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

const SAME_SITE = ['Sec-Fetch-Site' => 'same-origin'];
const WITH_SCRIPT = ['Sec-Fetch-Site' => 'same-origin', 'Accept' => 'application/json'];

it('saves a contact enquiry in the words the visitor saw, with an email to the team and one to the visitor', function () {
    Forms::page();

    $response = $this->post('/contact', [...Forms::answers(), 'country' => 'United Kingdom', 'website' => ''], WITH_SCRIPT);

    $response->assertOk()->assertExactJson(['done' => true]);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([]);

    $submission = Submission::query()->sole();
    expect($submission->kind)->toBe('contact')
        ->and($submission->status)->toBe('new')
        ->and($submission->name)->toBe('Ada Lovelace')
        ->and($submission->email)->toBe('ada@example.com')
        ->and($submission->page)->toBe('/contact')
        ->and($submission->ticked_means)->toBe('consent')
        ->and($submission->ticked_words)->toBe('I agree to be contacted by DBaaS Ltd about its services, in line with its')
        ->and($submission->private_file_id)->toBeNull()
        ->and($submission->answers)->toBe([
            ['field' => 'firstName', 'label' => 'First name', 'value' => 'Ada'],
            ['field' => 'lastName', 'label' => 'Last name', 'value' => 'Lovelace'],
            ['field' => 'email', 'label' => 'Email', 'value' => 'ada@example.com'],
            ['field' => 'country', 'label' => 'Country', 'value' => 'United Kingdom'],
            ['field' => 'serviceArea', 'label' => 'Service', 'value' => 'IT services'],
            // A line break is one character.
            ['field' => 'message', 'label' => 'Tell us about your project', 'value' => "Hello,\nWe need a new server."],
        ]);

    expect(Delivery::query()->orderBy('id')->get(['recipient', 'to_address', 'state'])->toArray())->toBe([
        ['recipient' => 'team', 'to_address' => 'team@dbaas.test', 'state' => Delivery::SENT],
        ['recipient' => 'visitor', 'to_address' => 'ada@example.com', 'state' => Delivery::SENT],
    ]);
});

it('takes the form without JavaScript and draws the page again with the words that thank the visitor', function () {
    Forms::page(section: ['successMessage' => 'Thank you, {company} will be in touch.']);

    $response = $this->post('/contact', Forms::answers(), SAME_SITE);

    $response->assertOk()->assertSee('Thank you, DBaaS Ltd will be in touch.');
    expect($response->getContent())
        ->toMatch('/<div id="f-contact-done" data-form-done role="status" tabindex="-1"\s+autofocus\s/')
        ->toMatch('/<div data-form-body [^>]*hidden\s*>/')
        ->not->toMatch('/data-form-summary[^>]*autofocus/')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([])
        ->and(Submission::query()->count())->toBe(1);
});

it('names every problem at once, in the order of the form, and saves nothing', function () {
    Forms::page();

    $this->post('/contact', ['email' => 'not an address', 'message' => str_repeat('a', 1001)], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertExactJson(['done' => false, 'problems' => [
            'firstName' => 'Please complete "First name".',
            'email' => 'Please enter a valid email address, for example name@example.com.',
            'serviceArea' => 'Please choose an option for "Service".',
            'message' => '"Tell us about your project" can have up to 1000 characters.',
            'consent' => 'Please tick this box to continue.',
        ]]);

    expect(Submission::query()->count())->toBe(0)->and(Delivery::query()->count())->toBe(0);
});

it('without JavaScript, puts the answers back and shows each problem at its field and in the summary', function () {
    Forms::page();

    $response = $this->post('/contact', ['firstName' => 'Ada', 'email' => 'ada@', 'message' => "Two\nlines", 'serviceArea' => 'Web and app services'], SAME_SITE);

    $response->assertStatus(422)
        ->assertSee('<div id="f-contact-problems" data-form-summary tabindex="-1" role="group" aria-labelledby="f-contact-problems-heading"', false)
        ->assertSee('There is a problem')
        ->assertSeeInOrder(['href="#f-contact-email"', 'Please enter a valid email address', 'href="#f-contact-consent"'], false)
        ->assertSee('value="Ada"', false)
        ->assertSee('value="ada@"', false)
        ->assertSee("Two\nlines</textarea>", false)
        ->assertSee('<option value="Web and app services" selected>', false)
        ->assertSee('<p id="f-contact-email-error" data-problem class="m-0 text-14 font-medium text-error"><span class="sr-only">Error: </span>Please enter a valid email address', false)
        ->assertDontSee('f-contact-firstName-error', false);
    expect($response->getContent())
        ->toMatch('/<input type="email" id="f-contact-email"[^>]*aria-describedby="f-contact-email-error"\s+aria-invalid="true"/')
        ->toMatch('/data-form-summary[^>]*autofocus/')
        ->toMatch('/<div id="f-contact-done"[^>]*hidden/')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('refuses a form that another website sent', function (array $headers, int $status) {
    Forms::page();

    $this->post('/contact', Forms::answers(), [...$headers, 'Accept' => 'application/json'])->assertStatus($status);
})->with([
    'from another site' => [['Sec-Fetch-Site' => 'cross-site'], 403],
    'from a link elsewhere' => [['Sec-Fetch-Site' => 'none'], 403],
    'with another origin' => [['Origin' => 'https://example.com'], 403],
    'with neither' => [[], 403],
    // The host the tests are sent to: that of APP_URL.
    'with this origin' => [fn () => ['Origin' => rtrim((string) config('app.url'), '/')], 200],
]);

it('refuses a form whose trap was filled in, as spam, and saves nothing', function () {
    Forms::page();

    $this->post('/contact', [...Forms::answers(), 'website' => 'https://spam.example'], WITH_SCRIPT)
        ->assertStatus(422)->assertExactJson(['done' => false, 'reason' => 'spam']);

    expect(Submission::query()->count())->toBe(0);
});

it('only takes forms on a page that shows one, and the kind from that page, never from the request', function () {
    Forms::page('quote', slug: 'get-quote');

    $this->post('/', Forms::answers(), WITH_SCRIPT)->assertNotFound();
    $this->post('/nowhere', Forms::answers(), WITH_SCRIPT)->assertNotFound();

    // Sent as a contact enquiry to the quote form: the quote form's own rules count.
    $this->post('/get-quote', [...Forms::answers(), 'formType' => 'contact', 'kind' => 'contact'], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertJsonPath('problems.phone', 'Please complete "Phone".');
    $this->post('/get-quote', Forms::answers('quote'), WITH_SCRIPT)->assertOk();

    expect(Submission::query()->sole()->kind)->toBe('quote');
});

it('refuses a choice that is not in the list', function () {
    Forms::page();

    $this->post('/contact', [...Forms::answers(), 'serviceArea' => 'Plumbing', 'country' => 'Atlantis'], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertExactJson(['done' => false, 'problems' => [
            'country' => 'Please choose an option for "Country".',
            'serviceArea' => 'Please choose an option for "Service".',
        ]]);
});

it('keeps one-line answers to one line, so that nothing can be added to an email', function () {
    Forms::page();

    $this->post('/contact', [...Forms::answers(), 'firstName' => "Ada\r\nBcc: someone@example.com", 'email' => "ada@example.com\nBcc: x@example.com"], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertJsonPath('problems.email', 'Please enter a valid email address, for example name@example.com.');

    $this->post('/contact', [...Forms::answers(), 'firstName' => "Ada\r\nBcc: someone@example.com"], WITH_SCRIPT)->assertOk();

    expect(Submission::query()->sole()->name)->toBe('Ada Bcc: someone@example.com Lovelace');
});

it('takes a CV as a private file, kept by its content and a clean name', function (string $name, string $bytes, string $type) {
    Forms::page('cv', slug: 'careers');

    $this->post('/careers', [...Forms::answers('cv'), 'cv' => UploadedFile::fake()->createWithContent($name, $bytes)], WITH_SCRIPT)->assertOk();

    $submission = Submission::query()->sole();
    $file = PrivateFile::query()->sole();
    expect($submission->private_file_id)->toBe($file->id)
        ->and($file->purpose)->toBe('cv')
        ->and($file->mime_type)->toBe($type)
        ->and($file->bytes)->toBe(strlen($bytes))
        ->and($file->path)->toStartWith($file->id.'/file.')
        ->and(file_get_contents(config('media.files_root').'/'.$file->path))->toBe($bytes)
        ->and($submission->answers)->toBe([
            ['field' => 'fullName', 'label' => 'Full name', 'value' => 'Ada Lovelace'],
            ['field' => 'email', 'label' => 'Email', 'value' => 'ada@example.com'],
            ['field' => 'role', 'label' => 'Role', 'value' => 'Bid Writer'],
        ]);
})->with([
    'a PDF' => ['Ada CV.pdf', FormFiles::pdf(), 'application/pdf'],
    'an old Word file' => ['ada.DOC', FormFiles::doc(), 'application/msword'],
    'a new Word file' => ['ada.docx', FormFiles::docx(), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
]);

it('refuses a file that is not what its name says, one with macros, and one that is too large', function (string $name, string $bytes, string $problem) {
    Forms::page('cv', slug: 'careers');

    $this->post('/careers', [...Forms::answers('cv'), 'cv' => UploadedFile::fake()->createWithContent($name, $bytes)], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertExactJson(['done' => false, 'problems' => ['cv' => $problem]]);

    expect(Submission::query()->count())->toBe(0)
        ->and(PrivateFile::query()->count())->toBe(0);
})->with([
    'a program called a PDF' => ['cv.pdf', "MZ\x90\x00program", 'Please attach a PDF, DOC or DOCX file.'],
    'a PDF called a Word file' => ['cv.docx', FormFiles::pdf(), 'Please attach a PDF, DOC or DOCX file.'],
    'a Word file with macros' => ['cv.doc', FormFiles::doc([['WordDocument', 2], ['_VBA_PROJECT', 2]]), 'Please attach a PDF, DOC or DOCX file.'],
    'a new Word file with macros' => ['cv.docx', FormFiles::docx(['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w/>', 'word/vbaProject.bin' => 'x']), 'Please attach a PDF, DOC or DOCX file.'],
    'another ending' => ['cv.txt', 'Ada Lovelace', 'Please attach a PDF, DOC or DOCX file.'],
    'an empty file' => ['cv.pdf', '', 'Please attach a PDF, DOC or DOCX file.'],
    'more than 5 MB' => ['cv.pdf', FormFiles::pdf().str_repeat(' ', 5 * 1024 * 1024), 'The file is too large. The limit is 5 MB.'],
]);

it('asks for the CV, and names a problem with the file together with all the others', function () {
    Forms::page('cv', slug: 'careers');

    $this->post('/careers', ['email' => 'ada'], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertExactJson(['done' => false, 'problems' => [
            'fullName' => 'Please complete "Full name".',
            'email' => 'Please enter a valid email address, for example name@example.com.',
            'cv' => 'Please attach a file for "CV (PDF or Word)".',
        ]]);
});

it('keeps a role that closed while the visitor was writing by its name, and refuses one that never was', function () {
    Forms::page('cv', slug: 'careers');
    $cv = fn () => UploadedFile::fake()->createWithContent('cv.pdf', FormFiles::pdf());

    $this->post('/careers', [...Forms::answers('cv'), 'role' => 'no-such-role', 'cv' => $cv()], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertExactJson(['done' => false, 'problems' => ['role' => 'Please choose an option for "Role".']]);

    Vacancy::query()->where('key', 'bid-writer')->update(['status' => 'closed']);
    $this->post('/careers', [...Forms::answers('cv'), 'cv' => $cv()], WITH_SCRIPT)->assertOk();

    expect(Submission::query()->sole()->answers[2])->toBe(['field' => 'role', 'label' => 'Role', 'value' => 'Bid Writer']);
});

it('asks for a phone number when a certificate is to be sent by WhatsApp', function () {
    Forms::page('certificate-request', ['consentLabel' => 'I confirm these details are correct.'], 'accreditations');

    $this->post('/accreditations', [...Forms::answers('certificate-request'), 'delivery' => 'WhatsApp'], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertExactJson(['done' => false, 'problems' => ['phone' => 'Please enter a phone number so we can reply by WhatsApp.']]);

    // A commitment has no document to send, so it is not a choice.
    $this->post('/accreditations', [...Forms::answers('certificate-request'), 'certificates' => ['Disability Confident employer']], WITH_SCRIPT)
        ->assertStatus(422)
        ->assertJsonPath('problems.certificates', 'Please choose an option for "Certificates needed".');

    $this->post('/accreditations', [...Forms::answers('certificate-request'), 'delivery' => 'WhatsApp', 'phone' => '+44 7700 900123'], WITH_SCRIPT)->assertOk();

    $submission = Submission::query()->sole();
    expect($submission->ticked_means)->toBe('accuracy')
        ->and($submission->ticked_words)->toBe('I confirm these details are correct.')
        ->and(array_column($submission->answers, 'value', 'field'))->toMatchArray([
            'certificates' => ['ISO 9001 quality management'],
            'delivery' => 'WhatsApp',
            'phone' => '+44 7700 900123',
        ]);
});

it('only stores an enquiry nobody is set to receive, and says so in the log', function () {
    Log::spy();
    Forms::page(recipients: ['contact' => '']);

    $this->post('/contact', Forms::answers(), WITH_SCRIPT)->assertOk();

    expect(Delivery::query()->pluck('recipient')->all())->toBe(['visitor']);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'Nobody is set to receive the contact form'));
});

it('refuses a request larger than any form, with the file limit when the form takes a file', function () {
    Forms::page('cv', slug: 'careers');

    $this->call('POST', '/careers', Forms::answers('cv'), [], [], ['CONTENT_LENGTH' => 9 * 1024 * 1024, 'HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_ACCEPT' => 'application/json'])
        ->assertStatus(413)
        ->assertExactJson(['done' => false, 'problems' => ['cv' => 'The file is too large. The limit is 5 MB.']]);
});
