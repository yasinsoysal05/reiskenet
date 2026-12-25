<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\ImageVariants;
use Symfony\Component\HttpFoundation\Response;

/**
 * /storage/v/{genişlik}/{yol}.webp: hazır sürümü sunar. Sürüm henüz yoksa ziyaretçi BEKLETİLMEZ: özgün görsele yönlendirilir
 * (eskiden olduğu gibi) ve sürüm yanıttan sonra arka planda üretilir; sonraki istekler statik dosyadan, küçük olarak gelir.
 */
class ImageVariantController extends Controller
{
    public function show(int $width, string $path): Response
    {
        abort_unless(str_ends_with($path, '.webp'), 404);
        $relative = substr($path, 0, -strlen('.webp'));
        abort_unless(ImageVariants::valid($width, $relative), 404);

        $target = ImageVariants::path($width, $relative);
        if (is_file($target)) {
            return response()->file($target, ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=31536000, immutable']);
        }
        abort_unless(is_file(ImageVariants::source($relative)), 404);

        app()->terminating(fn () => ImageVariants::generateWithSlot($width, $relative));

        return redirect(ImageVariants::original($relative))->withHeaders(['Cache-Control' => 'no-store']);
    }
}
