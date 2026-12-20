<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Media\PrivateFiles;
use App\Models\AuditEntry;
use App\Models\Submission;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The CV or attachment of an enquiry, for signed-in admins only (App\Policies\SubmissionPolicy::download). Always a
 * download, never kept by the browser or anything between, never run as a page, and written to the audit log.
 */
class EnquiryFileController extends Controller
{
    public function __invoke(Submission $submission): BinaryFileResponse
    {
        Gate::authorize('download', $submission);

        $file = $submission->file;
        abort_if($file === null, 404);
        $path = PrivateFiles::pathOf($file);
        abort_unless(is_file($path), 404);

        AuditEntry::record(AuditEntry::ENQUIRY_FILE, $submission->id, ['file' => $file->id]);

        $response = new BinaryFileResponse($path, 200, [
            'Content-Type' => $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
        // Symfony adds a plain-letters name beside one with other letters, for browsers that need it.
        $response->setContentDisposition('attachment', $file->name);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
