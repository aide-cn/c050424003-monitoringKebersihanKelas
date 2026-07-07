<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/view-image/{folder}/{filename}', function ($folder, $filename) {
    $path = "{$folder}/{$filename}";
    
    if (!Storage::disk('public')->exists($path)) {
        abort(404, 'Gambar tidak ditemukan');
    }
    
    return response()->file(storage_path('app/public/' . $path));
});