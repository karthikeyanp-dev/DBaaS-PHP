<?php

// Admin addresses outside Filament: the editor, its canvas and operations, uploads, CSV and downloads. They run in the
// 'web' and 'admin' middleware groups (bootstrap/app.php): signed in, the session limits, a finished authenticator
// code for admins. Roles are checked by policies in each one. Public pages are in routes/site.php, without a session.

use Illuminate\Support\Facades\Route;

Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
    // The editor's addresses come in Phase 2.
});
