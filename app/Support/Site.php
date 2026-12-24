<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Setting;
use App\Models\SocialMedia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ön yüzün ortak verileri: iletişim bilgileri, logo, sosyal medya ve görsel adresleri.
 * Telefon / e-posta / adres / WhatsApp tek yerden (Ayarlar › Genel) gelir; şablonlara elle yazılmaz.
 */
class Site
{
    /**
     * Dile göre değişen ayarlar (Ayarlar › Genel'de her ek dil için ayrı alan: "{ad}_{dil}").
     * Değer => [panel etiketi, adres mi, alan tipi].
     */
    public const LOCALIZED = [
        'site_name' => ['Site adı (firma adı)', false, 'text'],
        'site_tagline' => ['Slogan', false, 'text'],
        'site_desc' => ['Açıklama', false, 'textarea'],
        'site_address' => ['Adres', false, 'textarea'],
        'site_address_short' => ['Kısa adres (menü altı)', false, 'text'],
        'whatsapp_text' => ['WhatsApp hazır mesajı', false, 'text'],
        'privacy_url' => ['KVKK Aydınlatma Metni Sayfası', true, 'text'],
        'catalog_url' => ['Katalog sayfası (menüdeki "Ürün kataloğunu indir")', true, 'text'],
    ];

    /**
     * Footer yazıları (Ayarlar › Footer). Her dil ayrı ayardır: "{ad}_{dil}" (temel dil dahil).
     * Değer => [panel etiketi, varsayılan metin, alan tipi, en fazla karakter, açıklama].
     */
    public const FOOTER = [
        'footer_about' => ['Tanıtım yazısı', '', 'textarea', 600, 'Logonun altındaki yazı. Varsayılanı Ayarlar › Genel\'deki site açıklamasıdır; burada yazılan yalnızca footer\'ı değiştirir.'],
        'footer_products_title' => ['Ürünler sütununun başlığı', 'Ürünler', 'text', 80, ''],
        'footer_corporate_title' => ['Kurumsal sütununun başlığı', 'Kurumsal', 'text', 80, ''],
        'footer_mark' => ['Büyük arka plan yazısı', 'REİS KENET', 'text', 40, 'Footer\'ın altındaki büyük, soluk yazı. Uzun yazı sığmayabilir.'],
        'footer_copyright' => ['Telif yazısı', 'Tüm hakları saklıdır.', 'text', 200, 'Başına "© yıl site adı." kendiliğinden eklenir.'],
    ];

    /** Sosyal medya hesapları (Ayarlar › Sosyal Medya); şablondaki ikon adı => görünen ad. */
    public const SOCIALS = ['facebook' => 'Facebook', 'youtube' => 'YouTube', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'x' => 'X'];


    public static function setting(string $name, $default = null)
    {
        return Setting::option($name, $default);
    }


    /**
     * Ön yüzün (ya da verilen) dilindeki ayar değeri. Ek dillerde ("{ad}_en") boşsa Türkçe değer kullanılır:
     * metinler lang/en.json'daki karşılığıyla, adresler o dildeki sayfanın adresiyle.
     */
    public static function localized(string $name, $default = null, ?string $code = null): string
    {
        $base = (string) self::setting($name, $default);
        $code ??= Locales::current();
        if (Locales::isBase($code)) {
            return $base;
        }
        $own = trim((string) self::setting($name.'_'.$code, ''));
        if ($own !== '' || $base === '') {
            return $own;
        }

        return (self::LOCALIZED[$name][1] ?? false) ? Locales::translateUrl($base, Locales::base(), $code) : (string) __($base, [], $code);
    }


    /** Footer yazısı: panelde o dil için girilen metin, boşsa varsayılanı. */
    public static function footer(string $name, ?string $code = null): string
    {
        $code ??= Locales::current();
        $own = trim((string) self::setting($name.'_'.$code, ''));

        return $own !== '' ? $own : self::footerDefault($name, $code);
    }


    /** Footer yazısının varsayılanı: sabit metnin o dildeki karşılığı (Dil Metinleri); tanıtım yazısında site açıklaması. */
    public static function footerDefault(string $name, string $code): string
    {
        return $name === 'footer_about' ? self::localized('site_desc', null, $code) : (string) __(self::FOOTER[$name][1], [], $code);
    }


    public static function media($value): string
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return '';
        }

        if (is_numeric($value)) {
            $value = Media::getImageUrl((int) $value);
            if ($value === '' || $value === null) {
                return '';
            }
        }

        $value = trim((string) $value);
        if (Str::startsWith($value, ['http://', 'https://', '//', 'data:'])) {
            return $value;
        }
        if (Str::startsWith($value, 'public/')) {
            return Storage::url(substr($value, strlen('public/')));
        }
        if (Str::startsWith($value, 'storage/')) {
            return '/'.$value;
        }

        return Str::startsWith($value, '/') ? $value : '/'.$value;
    }


    /**
     * Görselin alt metni: önce bölümde yazılan, yoksa medya kütüphanesindeki (görsel her yerde aynı alt metinle gelir).
     * Süs amaçlı görselde boş döner (alt=""), böylece ekran okuyucular atlar.
     */
    public static function alt($value, ?string $override = null): string
    {
        $override = trim((string) $override);
        if ($override !== '') {
            return $override;
        }
        $value = is_numeric($value) ? (string) Media::getImageUrl((int) $value) : trim((string) $value);
        if ($value === '') {
            return '';
        }
        static::$altMemo ??= Media::query()->where('alttext', '!=', '')->pluck('alttext', 'image')
            ->mapWithKeys(fn ($alt, $image) => [MediaProcessor::relative($image) => (string) $alt])->all();

        return static::$altMemo[MediaProcessor::relative($value)] ?? '';
    }


    /** Alt metin hafızasını boşaltır (panelde alt metin güncellenince). */
    public static function forgetMediaMeta(): void
    {
        static::$altMemo = null;
    }


    /** Odak noktası değeri ("yatay% dikey%") geçerliyse biçimlenmiş hâliyle, değilse boş. */
    public static function focusValue(?string $value): string
    {
        if (! preg_match('/^\s*(\d{1,3}(?:\.\d+)?)%\s+(\d{1,3}(?:\.\d+)?)%\s*$/', (string) $value, $m) || $m[1] > 100 || $m[2] > 100) {
            return '';
        }

        return ((float) $m[1]).'% '.((float) $m[2]).'%';
    }


    /**
     * Fotoğrafın kırpılırken görünen bölgesi için satır içi stil ("object-position: 30% 20%").
     * Arka plan görselinde property: 'background-position'. Geçersiz ya da merkez ise boş döner.
     */
    public static function focus(?string $value, string $property = 'object-position'): string
    {
        $value = static::focusValue($value);

        return ($value === '' || $value === '50% 50%') ? '' : $property.': '.$value;
    }


    /** Başka bir sitenin adresi mi (http/https ve bu sitenin alan adından farklı)? Kartlarda yeni sekmede açılır. */
    public static function isExternal(string $href): bool
    {
        return (bool) preg_match('#^https?://#i', $href) && strcasecmp((string) parse_url($href, PHP_URL_HOST), request()->getHost()) !== 0;
    }


    /** Büyük harf; Türkçe sayfalarda i → İ, ı → I. */
    public static function upper(?string $text): string
    {
        $text = (string) $text;
        if (app()->getLocale() === 'tr') {
            $text = str_replace(['i', 'ı'], ['İ', 'I'], $text);
        }

        return mb_strtoupper($text, 'UTF-8');
    }


    public static function lines(?string $text): string
    {
        $parts = preg_split('/\r\n|\r|\n/', (string) $text) ?: [];

        return implode('<br>', array_map('e', array_filter(array_map('trim', $parts), fn ($l) => $l !== '')));
    }


    /**
     * Adres metni (satırlar `<br>` ile): "Cad. No: 7" ve "2000 Mah." bölünmez boşlukla bağlanır, dar sütunda "7" tek başına
     * alt satıra düşmez; kırılma gerekirse "Cad. No: 7" birlikte iner.
     */
    public static function address(?string $text): string
    {
        $parts = preg_split('/\r\n|\r|\n/', (string) $text) ?: [];
        $parts = array_map(function ($line) {
            $line = trim((string) $line);
            $line = preg_replace('/\s+(No\.?:?|Kat:?|Daire:?|D:)\s*(\d)/u', "\u{00A0}$1\u{00A0}$2", $line);

            return preg_replace('/(\d)\s+(Mah\.|Mahallesi|Sok\.|Sk\.)/u', "$1\u{00A0}$2", (string) $line);
        }, array_filter(array_map('trim', $parts), fn ($l) => $l !== ''));

        return implode('<br>', array_map('e', $parts));
    }

    public static function name(): string
    {
        return self::localized('site_name', 'REİS Kenet Teknolojileri') ?: 'REİS Kenet Teknolojileri';
    }

    /** Renkli logo (panel giriş ekranı, e-postalar). */
    public static function logo(): string
    {
        return self::media(self::setting('site_logo')) ?: asset('site/logo/reis-kenet-logo.png');
    }

    /** Koyu zemin için beyaz logo (site header / footer). */
    public static function logoLight(): string
    {
        return self::media(self::setting('site_logo_light')) ?: asset('site/logo/reis-kenet-logo-beyaz.png');
    }

    /** @return array{phone: string, phone_href: string, email: string, address: string, address_short: string} */
    public static function contact(): array
    {
        $phone = trim((string) self::setting('site_phone', ''));

        return [
            'phone' => $phone,
            'phone_href' => 'tel:'.preg_replace('/[^0-9+]/', '', $phone),
            'email' => trim((string) self::setting('site_email', '')),
            'address' => self::localized('site_address'),
            'address_short' => self::localized('site_address_short'),
        ];
    }

    /** WhatsApp bağlantısı; $text verilmezse dildeki hazır mesaj. */
    public static function whatsapp(?string $text = null): string
    {
        $number = preg_replace('/\D/', '', (string) self::setting('whatsapp', self::setting('site_phone', '')));
        if ($number === '') {
            return '';
        }
        $text ??= self::localized('whatsapp_text');

        return 'https://wa.me/'.$number.($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    public static function privacyUrl(): string
    {
        return self::localized('privacy_url') ?: Locales::home();
    }

    /** @return list<array{name: string, label: string, href: string}> */
    public static function socials(): array
    {
        static $values = null;
        $values ??= SocialMedia::query()->pluck('option_value', 'option_name')->all();
        $out = [];
        foreach (self::SOCIALS as $name => $label) {
            $href = trim((string) ($values[$name] ?? ''));
            if ($href !== '') {
                $out[] = ['name' => $name, 'label' => $label, 'href' => $href];
            }
        }

        return $out;
    }

    /** Panelin kart ızgaraları için (eski blok editörü önizlemesi) sütun sayısı. */
    public static function cardColumns(int $count, int $requested, string $variant = 'card', bool $balance = true): int
    {
        return max(1, min($requested, max(1, $count)));
    }
}
