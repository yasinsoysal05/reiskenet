<?php

namespace App\Support;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Dil Metinleri ekranındaki anahtar listesi: ön yüz şablonlarında (resources/views/site) ve blok tanımlarında geçen
 * __('...') metinleri, lang/*.json dosyalarındaki ve veritabanındaki anahtarlar.
 */
class TranslationKeys
{
    /** @return list<string> */
    public static function all(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget('translations:keys');
        }

        return Cache::rememberForever('translations:keys', function () {
            $keys = [];
            foreach (File::allFiles(resource_path('views/site')) as $file) {
                $keys = array_merge($keys, self::extract($file->getContents()));
            }
            $keys = array_merge($keys, array_values(array_filter(Site::FOOTER))); // footer yazılarının varsayılanları
            foreach (glob(lang_path('*.json')) ?: [] as $json) {
                $keys = array_merge($keys, array_keys((array) json_decode((string) file_get_contents($json), true)));
            }
            try {
                $keys = array_merge($keys, Translation::query()->distinct()->pluck('key')->all());
            } catch (\Throwable) {
                // tablo yoksa yalnızca dosyalar
            }
            $keys = array_values(array_unique(array_filter(array_map('strval', $keys), fn ($k) => $k !== '')));
            sort($keys, SORT_NATURAL | SORT_FLAG_CASE);

            return $keys;
        });
    }

    /** Blade / PHP kaynağındaki __('...'), __("...") ve trans_choice('...') çağrılarının ilk argümanı. */
    public static function extract(string $source): array
    {
        preg_match_all('/(?:__|trans_choice|@lang)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/u', $source, $m);

        return array_map(function ($quoted) {
            $q = $quoted[0];
            $inner = substr($quoted, 1, -1);

            return $q === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $inner) : stripcslashes($inner);
        }, $m[1]);
    }
}
