<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Headless service: point the web root at the API documentation.
Route::get('/', fn () => redirect('/docs/api'));
