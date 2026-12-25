<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Intervention\Image\Laravel\Facades\Image;

/**
 * İstenen genişlikte küçültülmüş WebP görsel sürümleri (liste kartları, küçük resimler, makale görselleri).
 * Özgün dosya olduğu gibi kalır; sürüm ilk istekte üretilip `storage/app/public/v/{genişlik}/{yol}.webp` altında saklanır ve
 * sonraki isteklerde web sunucusu tarafından doğrudan (statik) sunulur. Böylece 1080×1080 / 2 MB'lık bir PNG kapak,
 * 289 px'lik kartta ≈ 40 KB'lık WebP olarak iner.
 *
 * Kaynak: panelden yüklenenler (/storage/uploads/…) ve tasarımın görselleri (/site/img/…).
 *
 * Adres: /storage/v/{genişlik}/uploads/…/dosya.png.webp  (rota: ImageVariantController; genişlik WIDTHS içinden olmalı)
 */
final class ImageVariants
{
    /** İzin verilen sürüm genişlikleri (rastgele boyutla önbellek şişirilemesin). */
    public const WIDTHS = [160, 240, 320, 480, 640, 800, 1000, 1280, 1600, 1920];

    public const PREFIX = '/storage/v/';

    public const QUALITY = 80;

    /** Şablonlardaki `srcset` genişlikleri ve bu görsellerin en küçük dosya boyutu (daha hafif görsel olduğu gibi iner). */
    public const RESPONSIVE = [160, 320, 480, 640, 800, 1000, 1600];

    private const RESPONSIVE_MIN_BYTES = 12 * 1024;

    /** Kapalıyken attributes() boş döner: tasarımın HTML'iyle karşılaştırma yapan HtmlBlockConverter kapatır. */
    public static bool $responsive = true;

    /** Küçültülebilir mi? /storage/uploads/ ve /site/img/ altındaki jpg / png / webp (gif animasyonlu olabilir, svg zaten vektör). */
    public static function eligible(string $src): bool
    {
        return (bool) preg_match('#^/(?:storage/uploads|site/img)/[^?\#]+\.(?:jpe?g|png|webp)$#i', $src);
    }

    /** İstenen genişliği (CSS pikseli × yoğunluk) izin verilen en yakın büyük genişliğe yuvarlar. */
    public static function snap(int $width): int
    {
        foreach (self::WIDTHS as $allowed) {
            if ($allowed >= $width) {
                return $allowed;
            }
        }

        return self::WIDTHS[array_key_last(self::WIDTHS)];
    }

    /** @return array{0: int, 1: int}  [özgün genişlik, dosya boyutu (bayt)]; okunamıyorsa [0, 0] */
    public static function info(string $relative): array
    {
        return Cache::rememberForever('imgv:'.md5($relative), function () use ($relative) {
            $path = self::source($relative);
            $size = is_file($path) ? @getimagesize($path) : false;

            return $size ? [(int) $size[0], (int) @filesize($path)] : [0, 0];
        });
    }

    /**
     * Görselin $width piksel genişlikte gösterilecek sürümünün adresi. Küçültmeye değmeyen görsel (zaten hafif),
     * yerel olmayan ya da desteklenmeyen tür olduğu gibi döner.
     */
    public static function url(string $src, int $width): string
    {
        if (! self::eligible($src)) {
            return $src;
        }
        $relative = self::relative($src);
        $target = self::snap($width);
        [$original, $bytes] = self::info($relative);
        // okunamayan dosya ya da zaten hafif görsel (logo, simge, küçük resim): sürüm üretmeye değmez. Ağır dosya, genişliği hedeften
        // küçük olsa bile WebP'ye çevrilir (büyütülmez: sürüm özgün genişlikte kalır).
        if ($original <= 0 || $bytes < 60 * 1024) {
            return $src;
        }

        return self::PREFIX.$target.'/'.$relative.'.webp';
    }

    /** `srcset` değeri: "adres 480w, adres 960w …". Özgünden büyük genişlik eklenmez. */
    public static function srcset(string $src, array $widths): string
    {
        if (! self::eligible($src)) {
            return '';
        }
        $relative = self::relative($src);
        [$original] = self::info($relative);
        $parts = [];
        foreach (array_unique(array_map([self::class, 'snap'], $widths)) as $w) {
            if ($original > 0 && $w <= $original * 1.05) {
                $parts[] = self::PREFIX.$w.'/'.$relative.'.webp '.$w.'w';
            }
        }

        return implode(', ', $parts);
    }

    /** Genişlik izinli, yol `uploads/…` ya da `site/img/…` altında bir jpg / png / webp mi (".." yok)? */
    public static function valid(int $width, string $relative): bool
    {
        return in_array($width, self::WIDTHS, true) && ! str_contains($relative, '..') && (bool) preg_match('#^(?:uploads|site/img)/.+\.(?:jpe?g|png|webp)$#i', $relative);
    }

    public static function path(int $width, string $relative): string
    {
        return storage_path('app/public/v/'.$width.'/'.$relative.'.webp');
    }

    /** Özgün dosya: `uploads/…` yükleme diskinde, `site/img/…` tasarım klasöründe. */
    public static function source(string $relative): string
    {
        return str_starts_with($relative, 'site/') ? public_path($relative) : storage_path('app/public/'.$relative);
    }

    /** Özgün görselin adresi. */
    public static function original(string $relative): string
    {
        return str_starts_with($relative, 'site/') ? '/'.$relative : '/storage/'.$relative;
    }

    private static function relative(string $src): string
    {
        return str_starts_with($src, '/storage/') ? substr($src, strlen('/storage/')) : ltrim($src, '/');
    }

    /**
     * Şablondaki <img> için ` srcset="…" sizes="…"`; tarayıcı ekrana yeten en küçük sürümü indirir. `src` özgün görsel olarak kalır.
     * $sizes: görselin ekrandaki genişliği ("(min-width: 1000px) 400px, 100vw"). Hafif ya da küçültülemeyen görselde boş döner.
     */
    public static function attributes(string $src, string $sizes): string
    {
        if (! self::$responsive || ! self::eligible($src)) {
            return '';
        }
        [$original, $bytes] = self::info(self::relative($src));
        $srcset = $bytes < self::RESPONSIVE_MIN_BYTES ? '' : self::srcset($src, array_filter(self::RESPONSIVE, fn ($w) => $w <= $original * .9));

        return $srcset === '' ? '' : ' srcset="'.e($srcset.', '.$src.' '.$original.'w').'" sizes="'.e($sizes).'"';
    }

    /** Sürüm dosyasını (yoksa) üretir. @return string|null mutlak yol; kaynak yoksa / üretilemezse null */
    public static function generate(int $width, string $relative): ?string
    {
        if (! self::valid($width, $relative)) {
            return null;
        }
        $source = self::source($relative);
        $target = self::path($width, $relative);
        if (is_file($target)) {
            return $target;
        }
        if (! is_file($source)) {
            return null;
        }
        try {
            if (! is_dir(dirname($target))) {
                @mkdir(dirname($target), 0775, true);
            }
            $tmp = $target.'.'.getmypid().'.tmp';
            Image::read($source)->scaleDown($width)->toWebp(self::QUALITY)->save($tmp);
            rename($tmp, $target);

            return $target;
        } catch (\Throwable $e) {
            report($e);
            if (isset($tmp) && is_file($tmp)) {
                @unlink($tmp);
            }

            return null;
        }
    }

    /**
     * Ziyaretçi isteğinde senkron üretim yapılmaz (büyük PNG'de ~1 sn, bir sayfada onlarca görsel): sürüm yanıttan sonra, en çok
     * `$slots` eşzamanlı işle üretilir; yuva yoksa o sürüm bu sefer atlanır (bir sonraki istekte denenir). @return bool yuva bulundu mu
     */
    public static function generateWithSlot(int $width, string $relative, int $slots = 2): bool
    {
        for ($i = 0; $i < $slots; $i++) {
            $file = storage_path('framework/imgv-slot-'.$i);
            $handle = @fopen($file, 'c');
            if (! $handle) {
                continue;
            }
            @chmod($file, 0666); // web (www) ve komut (root) aynı kilidi kullanabilsin
            if (flock($handle, LOCK_EX | LOCK_NB)) {
                try {
                    self::generate($width, $relative);
                } finally {
                    flock($handle, LOCK_UN);
                    fclose($handle);
                }

                return true;
            }
            fclose($handle);
        }

        return false;
    }

    /**
     * Zengin metindeki yerel görselleri (<img src="/storage/uploads/…">) küçültülmüş sürümlerle değiştirir: `src` + `srcset` +
     * `sizes`, büyütme penceresi için `data-full` (1600 px'lik sürüm). Genişliği (width="…") belli olan yüzen görseller
     * kendi boyutunun 2 katına kadar sürüm alır.
     */
    public static function rewriteHtml(string $html): string
    {
        if (stripos($html, '/storage/uploads/') === false && stripos($html, '/site/img/') === false) {
            return $html;
        }

        return preg_replace_callback('#<img\b[^>]*>#i', function (array $m) {
            $tag = $m[0];
            if (! preg_match('#\bsrc="(/(?:storage/uploads|site/img)/[^"]+)"#i', $tag, $src) || ! self::eligible($src[1]) || stripos($tag, 'srcset=') !== false) {
                return $tag;
            }
            $shown = preg_match('#\bwidth="(\d{2,4})"#i', $tag, $w) ? (int) $w[1] : 0;
            $main = self::url($src[1], $shown > 0 ? (int) ceil($shown * 2) : 1000);
            if ($main === $src[1]) {
                return $tag; // zaten küçük ya da hafif
            }
            $attrs = ' data-full="'.e(self::url($src[1], 1600)).'"';
            if ($shown === 0 && ($srcset = self::srcset($src[1], [640, 1000, 1600])) !== '') {
                $attrs .= ' srcset="'.e($srcset).'" sizes="(max-width: 860px) 100vw, 780px"';
            }
            $tag = str_replace($src[0], 'src="'.e($main).'"', $tag);
            if (stripos($tag, ' decoding=') === false) {
                $attrs .= ' decoding="async"';
            }

            return preg_replace('#\s*/?>$#', $attrs.'>', $tag);
        }, $html) ?? $html;
    }
}
