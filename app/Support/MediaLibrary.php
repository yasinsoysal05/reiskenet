<?php

namespace App\Support;

use App\Models\Media;
use App\Services\BlockService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dosya yolu → görsel kütüphanesi kaydı. Ürün ve kategori görselleri kütüphane kaydının kimliğiyle saklanır; yolla gelen görseller
 * (tasarım dosyaları, eski kayıtlar) burada kimliğe çevrilir.
 */
class MediaLibrary
{
    /** Kütüphanede olmayan tasarım görsellerinin kopyalandığı klasör (public diski). */
    private const FOLDER = 'uploads/reis';

    /**
     * Görselin kütüphane kimliği. Kütüphanede yoksa eklenir: /storage altındaki dosya yerinde kaydedilir, public altındaki
     * tasarım görseli (/site/img/…) kütüphaneye kopyalanır. Dosya bulunamazsa ya da başka bir sitedeyse null.
     */
    public static function idFor(mixed $value, string $alt = '', int $userId = 1): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            return Media::query()->whereKey((int) $value)->exists() ? (int) $value : null;
        }
        if (Site::isExternal($value) || str_starts_with($value, 'data:') || str_contains($value, '..')) {
            return null;
        }

        $relative = MediaProcessor::relative($value);
        $source = public_path($relative);
        if (! Storage::disk('public')->exists($relative)) {
            if ($relative === '' || ! is_file($source)) {
                return null;
            }
            $relative = self::copyIn($source);
        }

        $id = Media::query()->where('image', 'public/'.$relative)->orderBy('id')->value('id');
        if ($id) {
            return (int) $id;
        }

        $media = new Media;
        $media->title = Str::headline(pathinfo($relative, PATHINFO_FILENAME));
        $media->alttext = Str::limit($alt, 250, '');
        $media->image = 'public/'.$relative;
        $media->user_id = $userId;
        $media->save();

        return MediaProcessor::describeFile($media, $relative)->id;
    }

    /** Blokların görsel alanlarındaki yolları kütüphane kimliğine çevirir; bulunamayan görselin yolu olduğu gibi kalır ve $missing'e eklenir. */
    public static function convertBlocks(array $blocks, int $userId = 1, array &$missing = []): array
    {
        return app(BlockService::class)->mapFields($blocks, function ($value, array $field, array $data) use ($userId, &$missing) {
            if (($field['type'] ?? '') !== 'image' || trim((string) $value) === '') {
                return $value;
            }
            $id = self::idFor($value, (string) ($data[$field['alt'] ?? 'alt'] ?? ''), $userId);
            if (! $id) {
                $missing[] = (string) $value;
            }

            return $id ?? $value;
        });
    }

    /** Dosyayı kütüphane klasörüne kopyalar; aynı adda farklı bir dosya varsa ad içeriğin özetiyle ayrılır. */
    private static function copyIn(string $source): string
    {
        $disk = Storage::disk('public');
        $relative = self::FOLDER.'/'.basename($source);
        if ($disk->exists($relative) && md5_file($disk->path($relative)) !== md5_file($source)) {
            $relative = self::FOLDER.'/'.pathinfo($source, PATHINFO_FILENAME).'-'.substr(md5_file($source), 0, 8).'.'.pathinfo($source, PATHINFO_EXTENSION);
        }
        if (! $disk->exists($relative) && ! $disk->put($relative, (string) file_get_contents($source))) {
            throw new \RuntimeException('Görsel kütüphaneye kopyalanamadı: '.$relative);
        }

        return $relative;
    }
}
