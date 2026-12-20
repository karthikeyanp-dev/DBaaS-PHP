<?php

use App\Forms\Deliveries;
use App\Models\Delivery;
use App\Models\Document;
use App\Models\Submission;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\Support\FormFiles;
use Tests\Support\Forms;
use Tests\Support\MediaFiles;

// The emails of a form are delivery rows saved with it: tried once after the answer, then by cron with longer waits
// for a day, each on its own, never twice (BUILD-PLAN.md, architecture 6; docs/site-behaviour.md, "Email").

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

const POSTED = ['Sec-Fetch-Site' => 'same-origin', 'Accept' => 'application/json'];

/** @return list<Email> the emails the array mailer took, in order */
function sentEmails(): array
{
    return Mail::mailer()->getSymfonyTransport()->messages()
        ->map(fn (SentMessage $sent): Email => $sent->getOriginalMessage())->values()->all();
}

/** A mail server that is down: every email fails, as it would on a refused connection. */
function mailServerDown(): void
{
    Mail::mailer()->setSymfonyTransport(new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Connection could not be established with host "smtp.example": refused by ada@example.com', 111);
        }

        public function __toString(): string
        {
            return 'down://';
        }
    });
}

it('sends the team every answer in the order of the form, and lets them answer the visitor', function () {
    Forms::page();

    $this->post('/contact', [...Forms::answers(), 'message' => "Hello <b>team</b>,\r\nA new server, please."], POSTED)->assertOk();

    $submission = Submission::query()->sole();
    [$team, $visitor] = sentEmails();
    $text = (string) $team->getTextBody();
    expect($team->getTo()[0]->getAddress())->toBe('team@dbaas.test')
        ->and($team->getReplyTo()[0]->getAddress())->toBe('ada@example.com')
        ->and($team->getSubject())->toBe('New contact enquiry from Ada Lovelace')
        ->and($team->getHeaders()->get('Auto-Submitted')?->getBodyAsString())->toBe('auto-generated')
        ->and($text)->toStartWith('The form below was sent through the website. It is also saved in the admin.')
        ->and($text)->toContain("First name: Ada\nLast name: Lovelace\nEmail: ada@example.com\nService: IT services\nSent from page: /contact")
        ->and($text)->toContain("Tell us about your project:\nHello <b>team</b>,\nA new server, please.")
        ->and($text)->toEndWith('Open in the admin: '.rtrim((string) config('app.url'), '/').'/admin/enquiries/'.$submission->id)
        ->and($text)->not->toContain('A file is attached')
        // What the visitor typed is never HTML in the email.
        ->and((string) $team->getHtmlBody())->toContain('Hello &lt;b&gt;team&lt;/b&gt;,<br>')
        ->and((string) $team->getHtmlBody())->not->toContain('<b>team</b>')
        ->and($visitor->getTo()[0]->getAddress())->toBe('ada@example.com');
});

it('says a file came with it, which stays in the admin', function () {
    Forms::page('cv', slug: 'careers');

    $this->post('/careers', [...Forms::answers('cv'), 'cv' => UploadedFile::fake()->createWithContent('cv.pdf', FormFiles::pdf())], POSTED)->assertOk();

    [$team] = sentEmails();
    expect($team->getSubject())->toBe('New CV from Ada Lovelace')
        ->and((string) $team->getTextBody())->toContain('A file is attached to this submission. Sign in to the admin to open it.')
        ->and($team->getAttachments())->toBe([]);
});

it('thanks the visitor by name, with nothing else they typed, and answers go to the public address', function () {
    Forms::page();

    $this->post('/contact', Forms::answers(), POSTED)->assertOk();

    $visitor = sentEmails()[1];
    expect($visitor->getSubject())->toBe('We have received your enquiry')
        ->and($visitor->getReplyTo()[0]->getAddress())->toBe('admin@dbaasltd.com')
        ->and($visitor->getHeaders()->get('Auto-Submitted')?->getBodyAsString())->toBe('auto-generated')
        ->and((string) $visitor->getTextBody())->toBe(implode("\n\n", [
            'Hello Ada Lovelace,',
            'Thank you for contacting DBaaS Ltd. Your enquiry has been submitted successfully and one of our specialists will be in touch with you shortly.',
            "Kind regards,\nDBaaS Ltd",
        ]))
        ->and((string) $visitor->getTextBody())->not->toContain('We need a new server');
});

it('greets without the name when the name could carry a link to a stranger', function (string $firstName) {
    Forms::page();

    $this->post('/contact', [...Forms::answers(), 'firstName' => $firstName, 'lastName' => ''], POSTED)->assertOk();

    expect((string) sentEmails()[1]->getTextBody())->toStartWith("Hello,\n\n");
})->with([
    'a web address' => 'Visit www.cheap-pills.example now',
    'a link' => 'https://example.com',
    'an address' => 'spam@example.com',
    'a domain' => 'cheap.pills',
]);

it('sends the visitor nothing when the words of that email are empty, and the team still gets theirs', function () {
    Forms::page();
    $wording = Document::query()->where('kind', 'wording')->sole();
    $published = $wording->published;
    $published['emails']['confirmation']['contactBody'] = '';
    $wording->published = $published;
    $wording->save();

    $this->post('/contact', Forms::answers(), POSTED)->assertOk();

    expect(Delivery::query()->pluck('recipient')->all())->toBe(['team'])
        ->and(sentEmails())->toHaveCount(1);
});

it('keeps the enquiry when the mail server is down, and tries each email again after a wait', function () {
    Log::spy();
    Forms::page();
    mailServerDown();

    $this->post('/contact', Forms::answers(), POSTED)->assertOk()->assertExactJson(['done' => true]);

    expect(Submission::query()->count())->toBe(1);
    foreach (Delivery::query()->get() as $delivery) {
        expect($delivery->state)->toBe(Delivery::WAITING)
            ->and($delivery->tries)->toBe(1)
            ->and($delivery->last_error)->toBe('TransportException 111')
            ->and($delivery->next_try_at?->timestamp)->toBe(now()->addMinute()->timestamp)
            ->and($delivery->locked_until)->toBeNull();
    }
    // The log names the enquiry and the problem, never what the mail server said about an address.
    Log::shouldHaveReceived('warning')->twice()->withArgs(fn (string $message): bool => str_contains($message, 'could not be sent (try 1)')
        && ! str_contains($message, 'ada@example.com') && ! str_contains($message, 'smtp.example'));

    // Not before its wait is over.
    expect(Deliveries::sendDue())->toBe(0);

    Mail::forgetMailers();
    $this->travel(61)->seconds();
    $this->artisan('forms:send-emails')->expectsOutput('2 emails sent.')->assertSuccessful();

    expect(Delivery::query()->pluck('state')->unique()->all())->toBe([Delivery::SENT])
        ->and(Delivery::query()->pluck('tries')->all())->toBe([2, 2])
        ->and(sentEmails())->toHaveCount(2);
});

it('waits longer after each failed try, and gives up after a day', function () {
    Forms::page();
    mailServerDown();
    $this->post('/contact', Forms::answers(), POSTED)->assertOk();
    $delivery = Delivery::query()->where('recipient', 'team')->sole();
    $start = $delivery->created_at;

    $waits = [];
    while ($delivery->state === Delivery::WAITING) {
        $this->travelTo($delivery->next_try_at);
        $before = $delivery->next_try_at;
        Deliveries::attempt($delivery->id);
        $delivery->refresh();
        if ($delivery->next_try_at !== null) {
            $waits[] = (int) $before->diffInMinutes($delivery->next_try_at);
        }
    }

    expect(array_slice($waits, 0, 7))->toBe([2, 5, 10, 15, 30, 60, 60])
        ->and($delivery->state)->toBe(Delivery::FAILED)
        ->and($delivery->next_try_at)->toBeNull()
        ->and($delivery->updated_at->lessThanOrEqualTo($start->copy()->addHours(Deliveries::GIVE_UP_HOURS)))->toBeTrue()
        ->and(Deliveries::failedCount())->toBe(1);
});

it('never sends an email that another run is sending', function () {
    Forms::page();
    mailServerDown();
    $this->post('/contact', Forms::answers(), POSTED);
    Mail::forgetMailers();
    $this->travel(61)->seconds();

    $taken = Delivery::query()->where('recipient', 'team')->sole();
    $taken->forceFill(['locked_until' => now()->addMinute()])->save();

    expect(Deliveries::attempt($taken->id))->toBeFalse()
        ->and(Deliveries::sendDue())->toBe(1)
        ->and(sentEmails())->toHaveCount(1);

    // A run that died lets go of it after two minutes.
    $this->travel(2)->minutes();
    expect(Deliveries::sendDue())->toBe(1)
        ->and(Deliveries::sendDue())->toBe(0)
        ->and(sentEmails())->toHaveCount(2);
});

it('runs the emails every minute from cron, never two runs at once', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => $event->description === 'forms:send-emails');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->expiresAt)->toBe(2);
});

it('builds the email when it is sent, from the words published then', function () {
    Forms::page();
    mailServerDown();
    $this->post('/contact', Forms::answers(), POSTED);

    $wording = Document::query()->where('kind', 'wording')->sole();
    $published = $wording->published;
    $published['emails']['notification']['contactSubject'] = 'Enquiry: {name}';
    $wording->published = $published;
    $wording->save();

    Mail::forgetMailers();
    $this->travel(61)->seconds();
    Deliveries::sendDue();

    expect(sentEmails()[0]->getSubject())->toBe('Enquiry: Ada Lovelace');
});
