<?php

// Public pages. They run in the 'site' middleware group: no session, no cookies, no CSRF token (bootstrap/app.php).

use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\HostCheckController;
use App\Http\Controllers\Site\PageController;
use Illuminate\Support\Facades\Route;

// Phase 0 developer page: shows that a page reads the database through the host's folder layout. Local and testing only.
Route::get('/host-check', HostCheckController::class);

Route::get('/', PageController::class);
Route::get('/{slug}', PageController::class)->where('slug', PageController::slugPattern());

// A form is sent to the page that shows it (App\Http\Controllers\Site\FormController).
Route::post('/', FormController::class);
Route::post('/{slug}', FormController::class)->where('slug', PageController::slugPattern());
