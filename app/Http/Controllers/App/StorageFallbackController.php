<?php

namespace App\Http\Controllers\App;

use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorageFallbackController extends Controller
{
    private const CACHE_MAX_AGE = 31536000;

    public function show(string $path): BinaryFileResponse
    {
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        $resolved = Helpers::resolveStoragePathForDisk($path);
        if (! $resolved) {
            abort(404);
        }

        $resolved = ltrim($resolved, '/');

        $disk = Storage::disk('public');
        if (! $disk->exists($resolved)) {
            abort(404);
        }

        $absolutePath = $disk->path($resolved);
        $mimeType = $disk->mimeType($resolved);
        $headers = [
            'Cache-Control' => 'public, max-age='.self::CACHE_MAX_AGE.', immutable',
        ];

        if ($mimeType) {
            $headers['Content-Type'] = $mimeType;
        }

        // nginx `error_page 404 /index.php` can leave status 404 while body is served — force 200.
        return response()->file($absolutePath, $headers)->setStatusCode(200);
    }
}
