<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorageImageController extends Controller
{
    /**
     * Serve file from storage/app/public using BinaryFileResponse.
     *
     * BinaryFileResponse streams the file from disk directly to the
     * client, which is the correct way to serve binary content with
     * Laravel — especially with PHP's built-in dev server
     * (`php artisan serve`) which struggles with reading the entire
     * file into memory via file_get_contents() and then returning
     * it as a plain Response body.
     */
    public function show(Request $request, string $path)
    {
        // Normalize — avoid path traversal
        $path = ltrim($path, '/');
        $path = str_replace('..', '', $path);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        $fullPath = $disk->path($path);

        // Use BinaryFileResponse — streams file from disk with correct
        // Content-Length, Content-Type, and Range request support.
        // This avoids the "Connection closed while receiving data" error
        // that occurs when using response($fileContent, ...) with the
        // PHP built-in dev server.
        /** @var BinaryFileResponse $response */
        $response = response()->file($fullPath);

        // CORS headers for Flutter / browser requests
        $origin = $request->headers->get('origin');
        $response->headers->set('Access-Control-Allow-Origin', $origin ?: '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        $response->headers->set('Access-Control-Expose-Headers', '*');
        $response->headers->set('Cache-Control', 'public, max-age=86400');

        return $response;
    }
}