<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TugasKebersihanController;
use App\Http\Controllers\Api\RuangKelasController;
use App\Http\Controllers\Api\StorageImageController;
use App\Http\Controllers\Api\RatingDosenController;
use App\Http\Controllers\Api\DebugRatingController;


// Route untuk Login (Tanpa Middleware / Bebas Akses)
Route::post('/login', [AuthController::class, 'login']);

// Serve image with CORS-friendly headers (PUBLIC - tanpa auth:sanctum)
Route::options('/storage-image/{path}', function () {
    return response('', 204)->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
        ->header('Access-Control-Expose-Headers', '*');
});

// Use catch-all parameter so {path} can include slashes, e.g. folder/filename.jpg
Route::get('/storage-image/{path}', [StorageImageController::class, 'show'])->where('path', '.*');

// Group Route yang Wajib Menggunakan Token (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/change-password', [AuthController::class, 'changePassword']);

    Route::prefix('tugas-kebersihan')
        ->controller(TugasKebersihanController::class)
        ->group(function (): void {
            Route::get('/', 'index');
            Route::get('/export/excel', 'exportExcel');
            Route::get('/{id}', 'show'); // MENDAFTARKAN FUNGSI SHOW
            Route::post('/update-status', 'updateStatus');
        });

    Route::prefix('ruang-kelas')
        ->controller(RuangKelasController::class)
        ->group(function (): void {
            Route::get('/', 'index');
            Route::get('/{id}/detail', 'show');
        });

    Route::prefix('penilaian')
        ->controller(RatingDosenController::class)
        ->group(function (): void {
            Route::post('/dosen', 'store');
        });

    // Debug: cek user yang dipakai token saat submit rating
    Route::prefix('debug')
        ->controller(DebugRatingController::class)
        ->group(function (): void {
            Route::post('/rating-user', 'test');
        });
});
