<?php

// Admin addresses outside Filament: the editor, its canvas and operations, uploads, CSV and downloads. They run in the
// 'web' and 'admin' middleware groups (bootstrap/app.php): signed in, the session limits, a finished authenticator
// code for admins. Roles are checked by policies in each one. Public pages are in routes/site.php, without a session.

use App\Http\Controllers\Admin\EditorController;
use App\Http\Controllers\Admin\EnquiryFileController;
use Illuminate\Support\Facades\Route;

Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
    // The editor: its page, the page drawn from the draft in its iframe, and what it saves, publishes and fetches.
    Route::get('editor', [EditorController::class, 'show'])->name('editor');
    Route::get('editor/canvas', [EditorController::class, 'canvas'])->name('editor.canvas');
    Route::get('editor/changes', [EditorController::class, 'changes'])->name('editor.changes');
    Route::get('editor/pictures', [EditorController::class, 'pictures'])->name('editor.pictures');
    Route::post('editor/save', [EditorController::class, 'save'])->name('editor.save');
    Route::post('editor/publish', [EditorController::class, 'publish'])->name('editor.publish');
    Route::post('editor/upload', [EditorController::class, 'upload'])->name('editor.upload');

    // The CV or attachment of an enquiry: admins only, as a download (App\Policies\SubmissionPolicy).
    Route::get('enquiries/{submission}/file', EnquiryFileController::class)->name('enquiries.file');
});
