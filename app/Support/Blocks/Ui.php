<?php

namespace App\Support\Blocks;

use App\Support\Site;

/** Blok şablonlarının (resources/views/site/blocks) ortak parçaları: bölüm nitelikleri, ikon, görsel, bağlantı, buton. */
class Ui
{
    /** Tasarımın SVG ikonları (site/partials/sprite). */
    public const ICONS = [
        '' => 'İkon yok', 'value' => 'Değer / onay', 'badge' => 'Garanti rozeti', 'ce' => 'CE', 'globe' => 'Dünya', 'truck' => 'Kamyon / teslimat',
        'gauge' => 'Gösterge / hız', 'hand' => 'El / kullanım', 'gear' => 'Dişli', 'wrench' => 'Anahtar / servis', 'clock' => 'Saat',
        'cal' => 'Takvim', 'check' => 'Onay işareti', 'pin' => 'Konum', 'phone' => 'Telefon', 'mail' => 'E-posta', 'wa' => 'WhatsApp',
        'tg' => 'Telegram', 'download' => 'İndir', 'play' => 'Oynat', 'arrow' => 'Ok',
    ];

    /** @var array<string, array{0: int, 1: int}|null> */
    protected static array $sizes = [];

    /** Başlığın kimliği: bölümün erişilebilir adı (aria-labelledby) ve sayfa içi bağlantı hedefi. */
    public static function headingId(array $d, array $block): string
    {
        return trim((string) ($d['heading_id'] ?? '')) ?: 'h-'.$block['id'];
    }

    /** <section> nitelikleri: zemin sınıfları, bölüm kimliği, başlık bağı. */
    public static function section(array $d, array $block, string $class = 'section', bool $background = true): string
    {
        if ($background) {
            $class .= match ($d['background'] ?? '') {
                'light' => ' light', 'white' => ' light is-white', 'dark' => ' dk', default => '',
            };
        }
        $out = trim((string) ($d['title'] ?? '')) !== '' ? 'aria-labelledby="'.e(self::headingId($d, $block)).'" ' : '';
        $out .= 'class="'.e($class).'"';

        return $out.(trim((string) ($d['anchor'] ?? '')) !== '' ? ' id="'.e(ltrim(trim($d['anchor']), '#')).'"' : '');
    }

    /** Listenin yalnızca dolu öğeleri: verilen alanlardan en az biri yazılmış olanlar. */
    public static function items(mixed $list, string ...$keys): array
    {
        return array_values(array_filter((array) $list, function ($item) use ($keys) {
            foreach ($keys as $key) {
                if (is_array($item) && trim((string) ($item[$key] ?? '')) !== '') {
                    return true;
                }
            }

            return false;
        }));
    }

    /** @return list<string> metin listesinin dolu satırları */
    public static function lines(mixed $list): array
    {
        return array_values(array_filter(array_map(fn ($v) => trim((string) $v), (array) $list), fn ($v) => $v !== ''));
    }

    /** Düz metin; satır sonları <br> olur. */
    public static function text(?string $text): string
    {
        return preg_replace('/\r\n|\r|\n/', '<br>', e(trim((string) $text)));
    }

    /** Vurgulu başlık: *yıldız* arasındaki sözcükler <em> ile çizilir. */
    public static function emphasis(?string $text): string
    {
        return preg_replace('/\*([^*]+)\*/u', '<em>$1</em>', e(trim((string) $text)));
    }

    public static function icon(?string $name, string $class = 'icon'): string
    {
        return $name && (isset(self::ICONS[$name]) || in_array($name, ['prev', 'next'], true))
            ? '<svg aria-hidden="true" class="'.e($class).'"><use href="#i-'.$name.'"></use></svg>'
            : '';
    }

    /** Kademeli belirme gecikmesi; $cycle verilirse her satırda baştan başlar. */
    public static function delay(int $i, float $step, ?int $cycle = null): string
    {
        $seconds = ($cycle ? $i % $cycle : $i) * $step;

        return $seconds > 0 ? ' style="--d:'.rtrim(number_format($seconds, 2, '.', ''), '0').'s"' : '';
    }

    /** href + dış bağlantı ve belgeler için yeni sekme. */
    public static function href(?string $url): string
    {
        $url = trim((string) $url);
        $blank = Site::isExternal($url) || preg_match('/\.(pdf|docx?|xlsx?|zip)$/i', (string) parse_url($url, PHP_URL_PATH));

        return 'href="'.e($url).'"'.($blank ? ' rel="noopener" target="_blank"' : '');
    }

    /** Görsel etiketi; genişlik / yükseklik dosyadan okunur (yüklenirken sayfa kaymaz). Seçenekler: class, style, high (ilk ekran), eager, sizes (ekrandaki genişlik). */
    public static function img(mixed $value, ?string $alt = '', array $o = []): string
    {
        $src = Site::media($value);
        if ($src === '') {
            return '';
        }
        $size = self::size($src);

        return '<img alt="'.e((string) $alt).'"'
            .(! empty($o['class']) ? ' class="'.e($o['class']).'"' : '')
            .' decoding="async"'
            .(! empty($o['high']) ? ' fetchpriority="high"' : (empty($o['eager']) ? ' loading="lazy"' : ''))
            .($size ? ' width="'.$size[0].'" height="'.$size[1].'"' : '')
            .(! empty($o['style']) ? ' style="'.e($o['style']).'"' : '')
            .\App\Support\ImageVariants::attributes($src, $o['sizes'] ?? '(min-width: 1000px) 640px, 100vw')
            .' src="'.e($src).'">';
    }

    /** Dosyadan okunan [genişlik, yükseklik]. @return array{0: int, 1: int}|null */
    public static function size(string $src): ?array
    {
        if (array_key_exists($src, self::$sizes)) {
            return self::$sizes[$src];
        }
        $path = rawurldecode((string) parse_url($src, PHP_URL_PATH));
        $file = public_path(ltrim($path, '/'));
        $size = ! str_contains($path, '..') && is_file($file) ? @getimagesize($file) : false;

        return self::$sizes[$src] = $size && $size[0] ? [$size[0], $size[1]] : null;
    }

    /** Butonun gittiği adres: elle yazılan bağlantı ya da Ayarlar › Genel'deki telefon / e-posta / WhatsApp. */
    public static function target(array $button): string
    {
        $contact = Site::contact();

        return match ($button['action'] ?? 'link') {
            'whatsapp' => Site::whatsapp(trim((string) ($button['message'] ?? '')) ?: null),
            'phone' => $contact['phone'] !== '' ? $contact['phone_href'] : '',
            'mail' => $contact['email'] !== '' ? 'mailto:'.$contact['email'] : '',
            default => trim((string) ($button['url'] ?? '')),
        };
    }

    public static function buttons(mixed $list, string $class = 'btn'): string
    {
        $out = '';
        foreach (self::items($list, 'label') as $button) {
            $url = self::target($button);
            if ($url === '') {
                continue;
            }
            $whatsapp = ($button['action'] ?? '') === 'whatsapp';
            $style = $whatsapp ? ' btn--wa' : (($button['style'] ?? '') === 'ghost' ? ' btn--ghost' : '');
            $icon = $whatsapp ? 'wa' : (string) ($button['icon'] ?? '');
            // Ok yazının sonunda, diğer ikonlar başında durur.
            $out .= '<a class="'.e($class.$style).'" '.self::href($url).'>'
                .($icon !== 'arrow' ? self::icon($icon) : '').e($button['label']).($icon === 'arrow' ? self::icon('arrow', 'icon arrow') : '').'</a>';
        }

        return $out;
    }

    /** "0,60" / "0.60" → 0.6 */
    public static function number(mixed $value): float
    {
        return (float) str_replace(',', '.', trim((string) $value));
    }

    /** Sayarak artan rakam mı? (tam sayı; yıllar hariç) */
    public static function counts(mixed $value): bool
    {
        return preg_match('/^\d{1,6}$/', trim((string) $value)) && ! ((int) $value >= 1900 && (int) $value <= 2100);
    }

    /** Rakam: tam sayıysa ekrana gelince sıfırdan sayar. */
    public static function counter(mixed $value): string
    {
        $value = trim((string) $value);

        return '<span'.(self::counts($value) ? ' data-count="'.$value.'"' : '').'>'.e($value).'</span>';
    }
}
