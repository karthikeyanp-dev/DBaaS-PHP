<?php

use App\Auth\CodeStep;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Filament\Widgets\FailedEmails;
use App\Http\Middleware\EndStaleSessions;
use App\Models\AuditEntry;
use App\Models\Delivery;
use App\Models\User;
use Livewire\Livewire;
use Tests\Support\Enquiries;
use Tests\Support\MediaFiles;

/*
| Enquiries, first part (Phase 4): the list, one enquiry and its file, for admins only. Who may open each address is
| walked in AdminRoutesTest; this checks what they see and what the download does.
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function signInForEnquiries(User $person): void
{
    test()->actingAs($person);
    $session = app('session')->driver();
    EndStaleSessions::start($session);
    CodeStep::passed($session, $person);
}

it('lists the enquiries newest first, with a failed email shown', function () {
    signInForEnquiries(User::factory()->admin()->withApp()->create());
    $quote = Enquiries::make('quote');
    $failed = Enquiries::make('contact', states: [Delivery::FAILED, Delivery::SENT]);
    $cv = Enquiries::cv();
    foreach ([$quote, $failed, $cv] as $at => $enquiry) {
        $enquiry->forceFill(['created_at' => now()->subHours(3 - $at)])->save();
    }

    Livewire::test(ListEnquiries::class)
        ->assertCanSeeTableRecords([$cv, $failed, $quote], inOrder: true)
        ->assertSee('Email not sent');

    $this->get('/admin/enquiries')
        ->assertOk()
        ->assertSee('Enquiries')
        ->assertSee('Quote')
        ->assertSee('CV');
});

it('shows one enquiry in the words the visitor saw, without changing it', function () {
    signInForEnquiries(User::factory()->admin()->withApp()->create());
    $enquiry = Enquiries::make('contact', states: [Delivery::SENT, Delivery::FAILED]);
    $before = $enquiry->fresh()?->toArray();

    $this->get("/admin/enquiries/{$enquiry->id}")
        ->assertOk()
        ->assertSee('Enquiry from Ada Lovelace')
        ->assertSee('Tell us about your project')
        // What the visitor typed is text, never HTML, and keeps its line breaks.
        ->assertSee('A new server.<br />', escape: false)
        ->assertSee('&lt;b&gt;Soon&lt;/b&gt;', escape: false)
        ->assertDontSee('<b>Soon</b>', escape: false)
        ->assertSee('Cloud computing, Databases')
        ->assertSee('Ticked: “I agree to be contacted.”', escape: false)
        ->assertSee('To the team, team@dbaasltd.test: sent')
        ->assertSee('To the visitor, ada@example.com: Email not sent, given up after 12 tries (TransportException 0)')
        ->assertDontSee('Download the');

    expect($enquiry->fresh()?->toArray())->toBe($before);
});

it('offers the CV of a CV enquiry', function () {
    signInForEnquiries(User::factory()->admin()->withApp()->create());
    $cv = Enquiries::cv();

    Livewire::test(ViewEnquiry::class, ['record' => $cv->id])
        ->assertActionVisible('download')
        ->assertSee('CV from Ada Lovelace')
        ->assertSee('Ada Lovelace CV.pdf ('.strlen(Enquiries::bytesOf($cv)).' B)');
});

it('gives an admin the file as a download that is never kept, and writes it to the audit log', function () {
    $admin = User::factory()->admin()->withApp()->create();
    signInForEnquiries($admin);
    $cv = Enquiries::cv();

    $response = $this->get("/admin/enquiries/{$cv->id}/file")->assertOk();

    expect($response->headers->get('Content-Type'))->toBe(Enquiries::pdfType())
        ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename="Ada Lovelace CV.pdf"')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; sandbox")
        ->and($response->streamedContent())->toBe(Enquiries::bytesOf($cv));

    $entry = AuditEntry::query()->sole();
    expect($entry->action)->toBe(AuditEntry::ENQUIRY_FILE)
        ->and($entry->user_id)->toBe($admin->id)
        ->and($entry->target)->toBe($cv->id)
        ->and($entry->details)->toBe(['file' => $cv->private_file_id]);
});

it('keeps the file from editors, and answers 404 when there is none', function () {
    $cv = Enquiries::cv();
    $contact = Enquiries::make();

    signInForEnquiries(User::factory()->editor()->create());
    $this->get("/admin/enquiries/{$cv->id}/file")->assertForbidden();

    signInForEnquiries(User::factory()->admin()->withApp()->create());
    $this->get("/admin/enquiries/{$contact->id}/file")->assertNotFound();
    $this->get('/admin/enquiries/01JZZZZZZZZZZZZZZZZZZZZZZZ/file')->assertNotFound();

    unlink(MediaFiles::folder().'/files/'.$cv->file?->path);
    $this->get("/admin/enquiries/{$cv->id}/file")->assertNotFound();

    expect(AuditEntry::query()->count())->toBe(0);
});

it('counts the emails not sent on the dashboard, for admins only', function () {
    Enquiries::make(states: [Delivery::FAILED, Delivery::FAILED]);
    Enquiries::make(states: [Delivery::SENT, Delivery::WAITING]);

    signInForEnquiries(User::factory()->admin()->withApp()->create());
    expect(FailedEmails::canView())->toBeTrue();
    Livewire::test(FailedEmails::class)->assertSee('Emails not sent')->assertSee('2');
    $this->get('/admin')->assertOk()->assertSeeLivewire(FailedEmails::class);

    signInForEnquiries(User::factory()->editor()->create());
    expect(FailedEmails::canView())->toBeFalse();
    $this->get('/admin')->assertOk()->assertDontSeeLivewire(FailedEmails::class);
});
