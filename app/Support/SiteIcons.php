<?php

namespace App\Support;

/**
 * Ön yüzde kullanılan Lucide ikonları (ISC lisansı) — tasarımdaki (html-site) setin aynısı.
 * Blok editöründeki "ikon" alanları da bu listeden seçilir.
 */
class SiteIcons
{
    /** @var array<string, array{label: string, svg: string}> */
    public const ICONS = [
        'arrow-right' => ['label' => 'Ok (sağ)', 'svg' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>'],
        'award' => ['label' => 'Ödül', 'svg' => '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>'],
        'chevron-down' => ['label' => 'Aşağı', 'svg' => '<path d="m6 9 6 6 6-6"/>'],
        'chevron-left' => ['label' => 'Sol', 'svg' => '<path d="m15 18-6-6 6-6"/>'],
        'chevron-right' => ['label' => 'Sağ', 'svg' => '<path d="m9 18 6-6-6-6"/>'],
        'chevron-up' => ['label' => 'Yukarı', 'svg' => '<path d="m18 15-6-6-6 6"/>'],
        'circle-check' => ['label' => 'Onay', 'svg' => '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>'],
        'clock' => ['label' => 'Saat', 'svg' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
        'download' => ['label' => 'İndir', 'svg' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>'],
        'mail' => ['label' => 'E-posta', 'svg' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>'],
        'map-pin' => ['label' => 'Konum', 'svg' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>'],
        'menu' => ['label' => 'Menü', 'svg' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>'],
        'phone' => ['label' => 'Telefon', 'svg' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>'],
        'search' => ['label' => 'Arama', 'svg' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>'],
        'settings' => ['label' => 'Ayarlar / Dişli', 'svg' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>'],
        'shield' => ['label' => 'Kalkan', 'svg' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>'],
        'star' => ['label' => 'Yıldız', 'svg' => '<path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/>'],
        'thermometer' => ['label' => 'Termometre', 'svg' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>'],
        'users' => ['label' => 'Kullanıcılar', 'svg' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
        'wind' => ['label' => 'Rüzgâr / Hava', 'svg' => '<path d="M12.8 19.6A2 2 0 1 0 14 16H2"/><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"/><path d="M9.8 4.4A2 2 0 1 1 11 8H2"/>'],
        'wrench' => ['label' => 'Anahtar / Servis', 'svg' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>'],
        'x' => ['label' => 'Kapat', 'svg' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'],
        'zap' => ['label' => 'Şimşek / Enerji', 'svg' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>'],
    ];

    /** Blok editöründe seçilebilen ikonlar (gezinme/arayüz ikonları hariç). */
    public const SELECTABLE = [
        'award', 'clock', 'users', 'map-pin', 'zap', 'shield', 'settings', 'thermometer',
        'wind', 'wrench', 'phone', 'mail', 'star', 'circle-check', 'download', 'search',
    ];

    /** @var array<string, string>|null Lucide setinin tamamı (app/Support/Icons/lucide-icons.php) */
    private static ?array $library = null;

    /** Tam Lucide seti: ad => SVG içeriği. Admin simge seçicisindeki her simge burada vardır. */
    public static function library(): array
    {
        return self::$library ??= require __DIR__.'/Icons/lucide-icons.php';
    }

    public static function exists(?string $name): bool
    {
        $name = (string) $name;

        return $name !== '' && (isset(self::ICONS[$name]) || isset(self::library()[$name]));
    }

    public static function svg(?string $name, string $class = 'w-4 h-4', ?string $style = null, bool $fill = false): string
    {
        // Tasarımdaki özel set önce; panelde Lucide kütüphanesinden seçilen her simge de çizilir.
        $paths = self::ICONS[$name ?? '']['svg'] ?? self::library()[$name ?? ''] ?? self::ICONS['circle-check']['svg'];
        $styleAttr = $style ? ' style="'.e($style).'"' : '';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="'.($fill ? 'currentColor' : 'none').'"'
            .' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"'
            .' class="'.e($class).'"'.$styleAttr.' aria-hidden="true">'.$paths.'</svg>';
    }

    /** @return array<string, string> ikon adı => etiket */
    public static function options(): array
    {
        $out = [];
        foreach (self::SELECTABLE as $name) {
            $out[$name] = self::ICONS[$name]['label'];
        }

        return $out;
    }

    /** Admin ikon önizlemesi için ham SVG yolları. */
    public static function adminMap(): array
    {
        $out = [];
        foreach (self::SELECTABLE as $name) {
            $out[$name] = ['label' => self::ICONS[$name]['label'], 'svg' => self::ICONS[$name]['svg']];
        }

        return $out;
    }
}
