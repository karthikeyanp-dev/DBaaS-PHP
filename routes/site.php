<?php

// Public pages. They run in the 'site' middleware group: no session, no cookies, no CSRF token (bootstrap/app.php).

use App\Http\Controllers\Site\HostCheckController;
use Illuminate\Support\Facades\Route;

// Phase 0 only: shows that a page reads the database through the host's folder layout. The home page replaces it.
Route::get('/', HostCheckController::class);
