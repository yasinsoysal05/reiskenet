<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Medya kütüphanesi görsellerinin işlenmesi: yükleme sonrası küçültme / yön düzeltme,
 * boyut bilgisi ve editör için küçük resim (WebP) üretimi.
 *
 * Yolların üç biçimi vardır: veritabanında "public/uploads/…", diskte "uploads/…" (public diski),
 * tarayıcıda "/storage/uploads/…". Aşağıdaki yardımcılar bunlar arasında çevirir.
 */
class MediaProcessor
{
    /** Yüklenen görselin en uzun kenarı bundan büyükse küçültülür. */
    /** Kütüphaneye yüklenebilen dosya türleri. */
    public const UPLOAD_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'mp4', 'webm', 'pdf', 'mp3', 'm4a', 'ogg', 'wav'];
    public const MAX_EDGE = 2560;

    /** Editör küçük resminin genişliği (px). */
    public const THUMB_WIDTH = 480;

    /** Kayıpsız büyük PNG (şeffaflık yok) bu boyutu aşarsa JPEG'e çevrilir. */
    public const PNG_TO_JPEG_BYTES = 800 * 1024;

    protected const RASTER = ['jpg', 'jpeg', 'png', 'webp'];

    /** "/storage/uploads/a b.jpg", "storage/…", "public/…" ya da "uploads/…" → "uploads/a b.jpg" (diskteki yol). */
    public static function relative(?string $value): string
    {
        $value = trim((string) $value);
        $value = parse_url($value, PHP_URL_PATH) ?: $value;
        $value = rawurldecode($value);
        $value = ltrim($value, '/');
        foreach (['storage/', 'public/'] as $prefix) {
            if (str_starts_with($value, $prefix)) {
                $value = substr($value, strlen($prefix));
            }
        }

        return $value;
    }

    /** Diskteki yoldan tarayıcı adresi ("/storage/uploads/…"; boşluk vb. kodlanır). */
    public static function url(string $relative): string
    {
        return '/storage/'.implode('/', array_map('rawurlencode', explode('/', $relative)));
    }

    public static function thumbRelative(string $relative): string
    {
        return dirname($relative).'/thumbs/'.basename($relative).'.webp';
    }

    public static function absolute(string $relative): string
    {
        return Storage::disk('public')->path($relative);
    }

    /**
     * Yeni yüklenen dosyayı işler (küçültme, yön, PNG→JPEG, boyut bilgisi, küçük resim) ve kaydı günceller.
     * Dosya adı değişebilir (PNG→JPEG); çağıran $media->image'i yeniden okumalıdır.
     */
    public static function process(Media $media): Media
    {
        $relative = self::relative($media->image);
        $absolute = self::absolute($relative);
        if (! is_file($absolute)) {
            return $media;
        }

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        if (in_array($extension, self::RASTER, true)) {
            try {
                $relative = self::optimize($relative, $media);
            } catch (\Throwable $e) {
                report($e); // işlenemeyen dosya olduğu gibi kalır
            }
        }

        return self::describeFile($media, $relative);
    }

    /** Boyut / tür bilgisini ve küçük resmi (yoksa) üretir; dosyaya dokunmaz (mevcut kayıtlar için). */
    public static function describeFile(Media $media, ?string $relative = null): Media
    {
        $relative ??= self::relative($media->image);
        $absolute = self::absolute($relative);
        if (! is_file($absolute)) {
            return $media;
        }

        $info = @getimagesize($absolute);
        $media->width = $info[0] ?? null;
        $media->height = $info[1] ?? null;
        $media->mime = $info['mime'] ?? (mime_content_type($absolute) ?: null);
        $media->size = filesize($absolute);
        $media->image = 'public/'.$relative;
        $media->saveQuietly();

        if (in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::RASTER, true)) {
            self::makeThumb($relative);
        }

        return $media;
    }

    /** Büyük görseli küçültür, EXIF yönünü uygular, şeffaf olmayan büyük PNG'yi JPEG'e çevirir. @return string yeni diskteki yol */
    protected static function optimize(string $relative, Media $media): string
    {
        $absolute = self::absolute($relative);
        $info = @getimagesize($absolute);
        if (! $info) {
            return $relative;
        }
        [$width, $height] = $info;
        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        $orientation = 1;
        if (in_array($extension, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($absolute)['Orientation'] ?? 1);
        }

        $tooBig = max($width, $height) > self::MAX_EDGE;
        $rotated = $orientation > 1;
        $heavyPng = $extension === 'png' && filesize($absolute) > self::PNG_TO_JPEG_BYTES;
        if (! $tooBig && ! $rotated && ! $heavyPng) {
            return $relative;
        }

        $image = Image::read($absolute);
        if ($rotated) {
            $image->orient();
        }
        if ($tooBig) {
            $image->scaleDown(self::MAX_EDGE, self::MAX_EDGE);
        }

        if ($heavyPng && ! self::hasAlpha($image)) {
            $target = preg_replace('/\.png$/i', '.jpg', $relative);
            if (! Storage::disk('public')->exists($target)) {
                $image->toJpeg(86)->save(self::absolute($target));
                @unlink($absolute);

                return $target;
            }
        }

        $image->save($absolute, quality: 86);

        return $relative;
    }

    /** Görselde yarı saydam / saydam piksel var mı? (küçültülmüş kopyada örnekleme) */
    protected static function hasAlpha($image): bool
    {
        $native = $image->core()->native();
        if (! $native instanceof \GdImage) {
            return true;
        }
        $small = imagescale($native, 64) ?: $native;
        $w = imagesx($small);
        $h = imagesy($small);
        for ($x = 0; $x < $w; $x++) {
            for ($y = 0; $y < $h; $y++) {
                if (((imagecolorat($small, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Editör ızgarası için küçük WebP (yalnızca yoksa). @return bool var mı */
    public static function makeThumb(string $relative, bool $force = false): bool
    {
        $thumb = self::absolute(self::thumbRelative($relative));
        if (is_file($thumb) && ! $force) {
            return true;
        }
        $source = self::absolute($relative);
        if (! is_file($source)) {
            return false;
        }
        try {
            if (! is_dir(dirname($thumb))) {
                @mkdir(dirname($thumb), 0775, true);
            }
            Image::read($source)->scaleDown(self::THUMB_WIDTH)->toWebp(78)->save($thumb);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Listeler için kayıt özeti (küçük resim varsa onun adresi). */
    public static function summary(Media $media): array
    {
        $relative = self::relative($media->image);
        $thumb = self::thumbRelative($relative);

        return [
            'id' => $media->id,
            'url' => self::url($relative),
            'thumb' => is_file(self::absolute($thumb)) ? self::url($thumb) : self::url($relative),
            'name' => basename($relative),
            'title' => (string) $media->title,
            'alt' => (string) $media->alttext,
            'caption' => (string) $media->caption,
            'w' => $media->width,
            'h' => $media->height,
            'size' => $media->size,
            'mime' => $media->mime,
            'date' => $media->created_at?->format('d.m.Y'),
        ];
    }

    /** Dosya adından okunaklı başlık ("IMG_2031-kopyasi.jpg" → "IMG 2031 kopyasi"). */
    public static function titleFrom(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);

        return Str::of($name)->replace(['_', '-'], ' ')->squish()->limit(120, '')->toString();
    }
}
