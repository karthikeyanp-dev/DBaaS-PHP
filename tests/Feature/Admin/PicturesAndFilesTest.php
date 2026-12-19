<?php

use App\Auth\CodeStep;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\UploadMedia;
use App\Http\Middleware\EndStaleSessions;
use App\Media\FileKind;
use App\Media\MediaFolders;
use App\Media\PictureMaker;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\Support\MediaFiles;

/*
| The "Pictures & files" screen (Phase 1): editors and admins upload a file with its alt text; MediaLibrary judges it.
*/

beforeEach(fn () => MediaFiles::useTemporaryFolders());
afterEach(fn () => MediaFiles::removeTemporaryFolders());

function signInForMedia(User $person): void
{
    test()->actingAs($person);
    $session = app('session')->driver();
    EndStaleSessions::start($session);
    CodeStep::passed($session, $person);
}

it('lets an editor upload a picture with its alt text', function () {
    $editor = User::factory()->editor()->create();
    signInForMedia($editor);

    Livewire::test(UploadMedia::class)
        ->fillForm([
            'file' => UploadedFile::fake()->createWithContent('Office.png', MediaFiles::png(500, 250)),
            'alt' => 'The office from the street',
            'caption' => 'Snow Hill',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin/pictures-and-files');

    $media = Media::query()->sole();

    expect($media->name)->toBe('Office.png')
        ->and($media->alt)->toBe('The office from the street')
        ->and($media->caption)->toBe('Snow Hill')
        ->and($media->created_by)->toBe($editor->id)
        ->and($media->current?->pictureWidths())->toBe([160, 320, 480, 500])
        ->and(is_file(MediaFolders::publicFolder($media->id, 1).'/office-500.webp'))->toBeTrue();
});

it('shows why a file was refused, on the file field', function (string $name, Closure $bytes, string $message) {
    signInForMedia(User::factory()->editor()->create());

    Livewire::test(UploadMedia::class)
        ->fillForm([
            'file' => UploadedFile::fake()->createWithContent($name, $bytes()),
            'alt' => 'Something',
        ])
        ->call('create')
        ->assertHasFormErrors(['file' => $message]);

    expect(Media::query()->count())->toBe(0);
})->with([
    'a HEIC photo' => ['IMG_0001.HEIC', fn () => MediaFiles::heic(), FileKind::HEIC],
    'a QuickTime video' => ['clip.mov', fn () => MediaFiles::quickTime(), FileKind::QUICKTIME],
    'a moving GIF' => ['dance.gif', fn () => MediaFiles::movingGif(), PictureMaker::MOVING],
    'a Word document' => ['cv.docx', fn () => "PK\x03\x04".str_repeat("\x00", 26), FileKind::UNKNOWN],
]);

it('needs alt text', function () {
    signInForMedia(User::factory()->editor()->create());

    Livewire::test(UploadMedia::class)
        ->fillForm(['file' => UploadedFile::fake()->createWithContent('a.png', MediaFiles::png(10, 10)), 'alt' => ''])
        ->call('create')
        ->assertHasFormErrors(['alt' => 'required']);

    expect(Media::query()->count())->toBe(0);
});

it('says so when the same file is uploaded again', function () {
    signInForMedia(User::factory()->editor()->create());
    $bytes = MediaFiles::png(40, 40);

    foreach (['first.png', 'second.png'] as $name) {
        Livewire::test(UploadMedia::class)
            ->fillForm(['file' => UploadedFile::fake()->createWithContent($name, $bytes), 'alt' => 'A square'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    expect(Media::query()->count())->toBe(1);
});

it('lists the files', function () {
    signInForMedia(User::factory()->editor()->create());

    Livewire::test(UploadMedia::class)
        ->fillForm(['file' => UploadedFile::fake()->createWithContent('Badge.png', MediaFiles::png(300, 100)), 'alt' => 'A badge'])
        ->call('create');

    Livewire::test(ListMedia::class)
        ->assertCanSeeTableRecords(Media::query()->get())
        ->assertSee('Badge.png')
        ->assertSee('300 × 100 px');
});

it('takes uploads of up to 50 MB in Livewire\'s temporary folder, and no more', function () {
    expect(config('livewire.temporary_file_upload.rules'))->toContain('max:51200')
        ->and(config('livewire.temporary_file_upload.max_upload_time'))->toBeGreaterThanOrEqual(15);

    signInForMedia(User::factory()->editor()->create());
    // Livewire keeps test uploads on a disk of its own.
    Storage::fake('tmp-for-tests');
    $address = URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5), absolute: false);

    // As Livewire's own upload script sends it.
    $json = ['Accept' => 'application/json'];

    $this->post($address, ['files' => [UploadedFile::fake()->create('big.mp4', 50 * 1024, 'video/mp4')]], $json)->assertOk();
    $this->post($address, ['files' => [UploadedFile::fake()->create('bigger.mp4', 50 * 1024 + 1, 'video/mp4')]], $json)
        ->assertStatus(422);
});

it('takes uploads into Livewire\'s temporary folder only from people signed in with a finished code', function () {
    // Livewire keeps test uploads on a disk of its own.
    Storage::fake('tmp-for-tests');
    $address = URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5), absolute: false);
    $file = fn () => ['files' => [UploadedFile::fake()->createWithContent('a.png', MediaFiles::png(10, 10))]];
    $json = ['Accept' => 'application/json'];

    $this->post($address, $file(), $json)->assertUnauthorized();

    $admin = User::factory()->admin()->withApp()->create();
    $this->actingAs($admin);
    EndStaleSessions::start(app('session')->driver());
    $this->post($address, $file(), $json)->assertForbidden();
    $this->assertGuest();

    signInForMedia(User::factory()->editor()->switchedOff()->create());
    $this->post($address, $file(), $json)->assertUnauthorized();
    $this->assertGuest();

    signInForMedia(User::factory()->editor()->create());
    $this->post($address, $file(), $json)->assertOk();
});
