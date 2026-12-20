<?php

use App\Forms\CompoundFile;
use App\Forms\FormFile;
use Tests\Support\FormFiles;

// The files of the forms are judged by their content, which must match their ending (docs/site-behaviour.md, "Files").

function fileWith(string $bytes): string
{
    $path = tempnam(sys_get_temp_dir(), 'form-file');
    file_put_contents($path, $bytes);
    register_shutdown_function(fn () => @unlink($path));

    return $path;
}

it('takes a PDF that starts and ends as one', function () {
    expect(FormFile::matches(fileWith(FormFiles::pdf()), 'pdf'))->toBeTrue()
        ->and(FormFile::matches(fileWith('%PDF-1.7 and nothing else'), 'pdf'))->toBeFalse()
        ->and(FormFile::matches(fileWith('<html>'.FormFiles::pdf()), 'pdf'))->toBeFalse()
        // The end must be within the last 1,024 bytes.
        ->and(FormFile::matches(fileWith(FormFiles::pdf()."\n".str_repeat(' ', 1100)), 'pdf'))->toBeFalse();
});

it('takes an old Word file by its directory, and refuses Excel, PowerPoint and macros', function () {
    expect(CompoundFile::names(FormFiles::doc()))->toBe([
        ['name' => 'Root Entry', 'type' => CompoundFile::ROOT],
        ['name' => 'WordDocument', 'type' => CompoundFile::STREAM],
        ['name' => '1Table', 'type' => CompoundFile::STREAM],
    ])
        ->and(FormFile::matches(fileWith(FormFiles::doc()), 'doc'))->toBeTrue()
        ->and(FormFile::matches(fileWith(FormFiles::doc([['worddocument', 2]])), 'doc'))->toBeTrue()
        ->and(FormFile::matches(fileWith(FormFiles::doc([['Workbook', 2]])), 'doc'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::doc([['PowerPoint Document', 2]])), 'doc'))->toBeFalse()
        // A storage of that name is not the stream Word writes.
        ->and(FormFile::matches(fileWith(FormFiles::doc([['WordDocument', 1]])), 'doc'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::doc([['WordDocument', 2], ['Macros', 1], ['_VBA_PROJECT', 2]])), 'doc'))->toBeFalse();
});

it('reads nothing into a compound file that does not add up', function (string $bytes) {
    expect(CompoundFile::names($bytes))->toBeNull()
        ->and(FormFile::matches(fileWith($bytes), 'doc'))->toBeFalse();
})->with([
    'too short' => fn () => substr(FormFiles::doc(), 0, 511),
    'another signature' => fn () => 'XXXXXXXX'.substr(FormFiles::doc(), 8),
    'another byte order' => fn () => substr_replace(FormFiles::doc(), "\xFF\xFE", 0x1C, 2),
    'an odd sector size' => fn () => substr_replace(FormFiles::doc(), pack('v', 10), 0x1E, 2),
    'no allocation table' => fn () => substr_replace(FormFiles::doc(), pack('V', 0), 0x2C, 4),
    'a directory beyond the end' => fn () => substr_replace(FormFiles::doc(), pack('V', 99), 0x30, 4),
    // The directory's sector says it is followed by itself: the chain is never followed for ever.
    'a chain that loops' => fn () => substr_replace(FormFiles::doc(), pack('V', 1), 512 + 4, 4),
    'only the header' => fn () => substr(FormFiles::doc(), 0, 512),
]);

it('takes a new Word file by the parts of its ZIP, and refuses one with macros', function () {
    $parts = [
        '[Content_Types].xml' => '<Types/>',
        'word/document.xml' => '<w:document/>',
    ];

    expect(FormFile::matches(fileWith(FormFiles::docx()), 'docx'))->toBeTrue()
        ->and(FormFile::matches(fileWith(FormFiles::docx([...$parts, 'word/vbaProject.bin' => 'macros'])), 'docx'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::docx(['[Content_Types].xml' => '<Types/>', 'xl/workbook.xml' => '<workbook/>'])), 'docx'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::docx(['word/document.xml' => '<w:document/>'])), 'docx'))->toBeFalse()
        ->and(FormFile::matches(fileWith('PK'.random_bytes(200)), 'docx'))->toBeFalse();
});

it('wants the content its ending says', function () {
    expect(FormFile::matches(fileWith(FormFiles::pdf()), 'docx'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::docx()), 'doc'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::doc()), 'pdf'))->toBeFalse()
        ->and(FormFile::matches(fileWith(FormFiles::pdf()), 'exe'))->toBeFalse()
        ->and(FormFile::endingOf('CV.PDF'))->toBe('pdf')
        ->and(FormFile::endingOf('cv.docx'))->toBe('docx')
        ->and(FormFile::endingOf('cv.pdf.exe'))->toBeNull()
        ->and(FormFile::endingOf('cv'))->toBeNull();
});

it('keeps a name that shows and saves safely', function (string $name, string $ending, string $clean) {
    expect(FormFile::cleanName($name, $ending))->toBe($clean);
})->with([
    'an ordinary one' => ['Ada Lovelace CV.pdf', 'pdf', 'Ada Lovelace CV.pdf'],
    'with folders' => ['C:\\Users\\ada\\Documents\\cv.docx', 'docx', 'cv.docx'],
    'with signs Windows refuses' => ['my: "cv"?*<>|.pdf', 'pdf', 'my cv.pdf'],
    // U+202E turns the direction of reading, so that "fdp.exe" would look like "exe.pdf".
    'turning the direction' => ["cv\u{202E}fdp.exe.pdf", 'pdf', 'cvfdp.exe.pdf'],
    'control characters' => ["cv\x00\n\tnew.doc", 'doc', 'cvnew.doc'],
    'nothing left' => ['....pdf', 'pdf', 'file.pdf'],
    'too long' => [str_repeat('a', 150).'.docx', 'docx', str_repeat('a', 95).'.docx'],
]);
