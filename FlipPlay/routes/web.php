<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

// Serve public storage assets (/storage/covers/...) reliably even if Windows symlink is unavailable
Route::get('/storage/{path}', function (string $path) {
    $disk = Storage::disk('public');
    $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');

    if ($cleanPath === '' || !$disk->exists($cleanPath)) {
        abort(404, 'Asset not found.');
    }

    return $disk->response($cleanPath);
})->where('path', '.*')->name('storage.public');

// Allow routes without /api prefix as well for testing flexibility
require __DIR__ . '/api.php';
