<?php

namespace App\Support;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\FileLoader;

/**
 * Arayüz metinleri panelden düzenlenir (Ayarlar › Dil Metinleri, `translations` tablosu).
 *
 * Şablonlarda metin, temel dildeki (Türkçe) hâliyle yazılır: __('Bilgi Alın'). Laravel bir dilin JSON çevirilerini
 * yüklerken önce lang/{dil}.json okunur, sonra veritabanındaki kayıtlar bunun üstüne yazılır; panelden yapılan
 * değişiklik dosyadakini geçersiz kılar. Boş bırakılan değer anahtarın kendisini gösterir.
 * Grup dosyaları (lang/tr/admin.php gibi panel metinleri) olduğu gibi dosyadan okunur.
 */
class DatabaseTranslationLoader extends FileLoader
{
    public function load($locale, $group, $namespace = null)
    {
        $lines = parent::load($locale, $group, $namespace);

        if ($group === '*' && $namespace === '*') {
            $lines = array_replace($lines, self::fromDatabase((string) $locale));
        }

        return $lines;
    }

    /** @return array<string, string> */
    public static function fromDatabase(string $locale): array
    {
        return Cache::rememberForever(self::cacheKey($locale), function () use ($locale) {
            try {
                if (! Schema::hasTable('translations')) {
                    return [];
                }

                return Translation::query()
                    ->where('language_code', $locale)
                    ->whereNotNull('value')
                    ->where('value', '!=', '')
                    ->pluck('value', 'key')
                    ->map(fn ($value, $key) => self::withTrailingSpace((string) $key, (string) $value))
                    ->all();
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * "Görsel ", "Videoyu oynat: " gibi anahtarların sonundaki boşluk metnin parçasıdır (ardından sayı / ad gelir). Panel formu
     * boşlukları kırptığı için karşılıkta eksikse burada tamamlanır ("Image3" değil "Image 3").
     */
    public static function withTrailingSpace(string $key, string $value): string
    {
        return str_ends_with($key, ' ') && ! str_ends_with($value, ' ') ? $value.' ' : $value;
    }

    public static function cacheKey(string $locale): string
    {
        return 'translations:'.$locale.':'.(int) Cache::get('translations:version', 0);
    }

    /** Panelde bir metin değişince tüm dillerin önbelleği yenilenir (sayfa önbelleği de). */
    public static function flush(): void
    {
        Cache::forever('translations:version', (int) Cache::get('translations:version', 0) + 1);
        if (class_exists(PageCache::class)) {
            PageCache::flush();
        }
    }
}
