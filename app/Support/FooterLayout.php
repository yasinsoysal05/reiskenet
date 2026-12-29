<?php

namespace App\Support;

use App\Models\Footer;
use App\Models\Menu;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Blocks\Ui;

/**
 * Footer düzeni (Ayarlar › Footer): sütunlar ve içerikleri, büyük arka plan yazısı, alt satır, renkler. Dil başına bir kayıt
 * (`footers.blocks`). Kayıt yoksa varsayılan düzen çizilir: tasarımın üç sütunu; yazıları Site::FOOTER'dan, bağlantıları `menus`
 * tablosunun `footer` / `legal` konumlarından gelir.
 *
 * Düzen: {gap, colors: {background, text, heading, link}, columns: [{width, align, widgets: [...]}], mark: {show, text},
 *         bar: {show, text, links, social}}
 * İçerik (widget) tipleri WIDGETS'tadır. Bağlantı: {label, url} ya da kayda bağlı {type: product|product_category, item_id, label}.
 */
class FooterLayout
{
    /** İçerik tipi => [panel adı, ikon, açıklama]. */
    public const WIDGETS = [
        'logo' => ['Logo / görsel', 'ti-photo', 'Site logosu ya da kütüphaneden bir görsel'],
        'text' => ['Yazı', 'ti-align-left', 'Başlık ve paragraf'],
        'menu' => ['Menü', 'ti-list', 'Başlık ve bağlantı listesi'],
        'products' => ['Ürünler', 'ti-package', 'Ürün modülünden kendiliğinden gelen liste'],
        'contact' => ['İletişim', 'ti-phone', "Ayarlar › Genel'deki telefon, e-posta, adres"],
        'social' => ['Sosyal medya', 'ti-share', "Ayarlar › Sosyal Medya'daki hesapların ikonları"],
    ];

    /** Ürünler içeriğinin listeleme seçenekleri. */
    public const PRODUCT_LISTS = [
        'auto' => 'Kategoriler ve ilk kategorinin ürünleri',
        'categories' => 'Yalnızca kategoriler',
        'products' => 'Bütün ürünler',
        'category' => 'Bir kategorinin ürünleri',
    ];

    public const COLORS = ['background' => ['Zemin', '#07080A'], 'heading' => ['Başlıklar', '#A7AAB0'], 'text' => ['Yazılar', '#A7AAB0'], 'link' => ['Bağlantılar', '#DCDAD5']];

    public const CONTACT_ITEMS = ['phone' => 'Telefon', 'whatsapp' => 'WhatsApp', 'email' => 'E-posta', 'address' => 'Adres'];

    public const MAX_COLUMNS = 6;

    protected const DEFAULT_COLUMNS = '1.4fr 1fr 1fr';

    protected const DEFAULT_GAP = 40;

    protected const LOGO_WIDTH = 150;

    public static function saved(string $code): ?array
    {
        $blocks = Footer::query()->where('language_code', $code)->where('name', 'layout')->value('blocks');

        return is_array($blocks) && $blocks !== [] ? self::normalize($blocks) : null;
    }

    public static function get(string $code): array
    {
        return self::saved($code) ?? self::default($code);
    }

    public static function save(string $code, array $layout): void
    {
        Footer::query()->updateOrCreate(['language_code' => $code, 'name' => 'layout'], ['blocks' => self::normalize($layout)]);
    }

    /** Kaydı siler: footer yeniden varsayılan düzenle çizilir. */
    public static function reset(string $code): void
    {
        Footer::query()->where('language_code', $code)->where('name', 'layout')->get()->each->delete();
    }

    public static function default(string $code): array
    {
        return self::normalize([
            'gap' => self::DEFAULT_GAP,
            'columns' => [
                ['width' => 1.4, 'widgets' => [['type' => 'logo'], ['type' => 'text', 'text' => Site::footer('footer_about', $code)]]],
                ['width' => 1, 'widgets' => [['type' => 'products', 'title' => Site::footer('footer_products_title', $code), 'list' => 'auto']]],
                ['width' => 1, 'widgets' => [['type' => 'menu', 'title' => Site::footer('footer_corporate_title', $code), 'links' => self::menuLinks('footer', $code)]]],
            ],
            'mark' => ['show' => true, 'text' => Site::footer('footer_mark', $code)],
            'bar' => ['show' => true, 'text' => '© {yıl} {site}. '.Site::footer('footer_copyright', $code), 'links' => self::menuLinks('legal', $code), 'social' => true],
        ]);
    }

    /** Menüler tablosundaki eski footer menüsü. */
    protected static function menuLinks(string $location, string $code): array
    {
        return Menu::query()->where('language_code', $code)->where('location', $location)->orderBy('position')->orderBy('id')->get()
            ->map(fn (Menu $menu) => $menu->isItem()
                ? ['type' => $menu->type, 'item_id' => $menu->item_id, 'label' => (string) $menu->title]
                : ['label' => (string) $menu->title, 'url' => (string) $menu->url])->all();
    }

    /** Düzendeki adresli bağlantılar (ürün / kategori kaydına bağlı olanlar hariç). @return list<array{title: string, url: string}> */
    public static function plainLinks(array $layout): array
    {
        $lists = array_merge([$layout['bar']['links']], ...array_map(fn ($column) => array_column($column['widgets'], 'links'), $layout['columns']));

        return array_map(fn ($link) => ['title' => $link['label'], 'url' => $link['url']], array_values(array_filter(array_merge(...$lists), fn ($link) => isset($link['url']))));
    }

    /** Panelden gelen düzeni bilinen alanlara ve sınırlara indirir. */
    public static function normalize(array $in): array
    {
        $colors = [];
        foreach (array_keys(self::COLORS) as $name) {
            $value = $in['colors'][$name] ?? '';
            $colors[$name] = is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : '';
        }
        $columns = [];
        foreach (array_slice(self::rows($in['columns'] ?? []), 0, self::MAX_COLUMNS) as $column) {
            $columns[] = [
                'width' => round(max(.5, min(3, (float) ($column['width'] ?? 1))), 1),
                'align' => in_array($column['align'] ?? '', ['center', 'right'], true) ? $column['align'] : 'left',
                'widgets' => array_values(array_filter(array_map([self::class, 'widget'], array_slice(self::rows($column['widgets'] ?? []), 0, 12)))),
            ];
        }

        return [
            'gap' => max(0, min(120, (int) ($in['gap'] ?? self::DEFAULT_GAP))),
            'colors' => $colors,
            'columns' => $columns,
            'mark' => ['show' => (bool) ($in['mark']['show'] ?? false), 'text' => self::text($in['mark']['text'] ?? '', 40)],
            'bar' => [
                'show' => (bool) ($in['bar']['show'] ?? false),
                'text' => self::text($in['bar']['text'] ?? '', 300),
                'links' => self::links($in['bar']['links'] ?? []),
                'social' => (bool) ($in['bar']['social'] ?? false),
            ],
        ];
    }

    protected static function widget(array $in): ?array
    {
        $type = $in['type'] ?? '';
        if (! is_string($type) || ! isset(self::WIDGETS[$type])) {
            return null;
        }
        if ($type === 'logo') {
            return ['type' => $type, 'image' => max(0, (int) ($in['image'] ?? 0)), 'width' => max(40, min(480, (int) ($in['width'] ?? self::LOGO_WIDTH))), 'url' => self::link($in['url'] ?? '')];
        }

        return ['type' => $type, 'title' => self::text($in['title'] ?? '', 80)] + match ($type) {
            'text' => ['text' => self::text($in['text'] ?? '', 2000)],
            'menu' => ['links' => self::links($in['links'] ?? [])],
            'products' => [
                'list' => is_string($in['list'] ?? null) && isset(self::PRODUCT_LISTS[$in['list']]) ? $in['list'] : 'auto',
                'category_id' => (int) ($in['category_id'] ?? 0),
            ],
            'contact' => ['items' => array_values(array_intersect(array_keys(self::CONTACT_ITEMS), (array) ($in['items'] ?? array_keys(self::CONTACT_ITEMS))))],
            default => [],
        };
    }

    protected static function links(mixed $in): array
    {
        $out = [];
        foreach (array_slice(self::rows($in), 0, 60) as $link) {
            $label = self::text($link['label'] ?? '', 160);
            if (is_string($link['type'] ?? null) && isset(Menu::ITEM_TYPES[$link['type']])) {
                $out[] = ['type' => $link['type'], 'item_id' => (int) ($link['item_id'] ?? 0), 'label' => $label];
            } elseif ($label !== '') {
                $out[] = ['label' => $label, 'url' => self::link($link['url'] ?? '')];
            }
        }

        return $out;
    }

    /** @return list<array> */
    protected static function rows(mixed $in): array
    {
        return array_values(array_filter(is_array($in) ? $in : [], 'is_array'));
    }

    protected static function text(mixed $value, int $max): string
    {
        return is_scalar($value) ? mb_substr(trim(str_replace("\r\n", "\n", (string) $value)), 0, $max) : '';
    }

    /** Bağlantı adresi; betik çalıştıran şemalar (javascript:, data:) kabul edilmez. */
    protected static function link(mixed $value): string
    {
        $url = self::text($value, 500);

        return preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) && ! preg_match('~^(https?|tel|mailto):~i', $url) ? '' : $url;
    }

    /** Başka dilin düzeni bu dile uyarlanır (kaydedilmez): bağlantılar o dildeki sayfalara, sabit metinler Dil Metinleri'ndeki karşılıklarına çevrilir. */
    public static function translated(string $from, string $to): array
    {
        $layout = self::get($from);
        $names = self::menuNames($to);
        $links = function (array $links) use ($from, $to, $names) {
            return array_values(array_filter(array_map(function (array $link) use ($from, $to, $names) {
                if (isset($link['type'])) {
                    $version = self::version($link['type'], $link['item_id'], $to);

                    return $version ? ['item_id' => $version->id, 'label' => ''] + $link : null;
                }
                $url = Locales::translateUrl($link['url'], $from, $to);

                return ['label' => $names[$url] ?? self::phrase($link['label'], $to), 'url' => $url];
            }, $links)));
        };
        foreach ($layout['columns'] as &$column) {
            foreach ($column['widgets'] as &$widget) {
                foreach (['title', 'text'] as $field) {
                    if (isset($widget[$field])) {
                        $widget[$field] = $widget[$field] === Site::footer('footer_about', $from) ? Site::footer('footer_about', $to) : self::phrase($widget[$field], $to);
                    }
                }
                if (isset($widget['links'])) {
                    $widget['links'] = $links($widget['links']);
                }
                if (! empty($widget['url'])) {
                    $widget['url'] = Locales::translateUrl($widget['url'], $from, $to);
                }
                if (! empty($widget['category_id'])) {
                    $widget['category_id'] = (int) self::version('product_category', $widget['category_id'], $to)?->id;
                }
            }
            unset($widget);
        }
        unset($column);
        $layout['bar']['text'] = str_replace(Site::footer('footer_copyright', $from), Site::footer('footer_copyright', $to), $layout['bar']['text']);
        $layout['bar']['links'] = $links($layout['bar']['links']);

        return self::normalize($layout);
    }

    /** Sayfaların o dildeki menülerde geçen kısa adları (sayfa başlığı çoğu zaman bağlantı yazısı olamayacak kadar uzundur). @return array<string, string> adres => ad */
    public static function menuNames(string $code): array
    {
        return Menu::query()->where('language_code', $code)->where('type', 'link')->where('title', '!=', '')
            ->where('url', 'like', '/%')->orderByRaw("location = 'primary'")->pluck('title', 'url')->all();
    }

    protected static function phrase(string $text, string $to): string
    {
        return $text === '' ? '' : (string) __($text, [], $to);
    }

    protected static function version(string $type, int $id, string $to): Product|ProductCategory|null
    {
        $item = (Menu::ITEM_TYPES[$type])::query()->find($id);

        return $item ? Locales::versions($item)->get($to) : null;
    }

    // ------------------------------------------------------------------ çizim

    /** Şablonun verisi, şu anki dilde: boş içerikler ve yayında olmayan bağlantılar ayıklanmış. */
    public static function render(?array $layout = null): array
    {
        $layout ??= self::get(Locales::current());
        $columns = [];
        foreach ($layout['columns'] as $column) {
            $widgets = array_values(array_filter(array_map([self::class, 'resolve'], $column['widgets'])));
            // İçeriği olup da gösterecek bir şeyi kalmayan sütun gizlenir; bilerek boş bırakılan sütun boşluk olarak kalır.
            if ($widgets === [] && $column['widgets'] !== []) {
                continue;
            }
            $columns[] = ['widgets' => $widgets] + $column;
        }

        $grid = implode(' ', array_map(fn ($column) => (string) $column['width'].'fr', $columns));
        $style = $grid === self::DEFAULT_COLUMNS && $layout['gap'] === self::DEFAULT_GAP ? '' : "--f-cols:{$grid};--f-gap:{$layout['gap']}px";
        $colors = implode(';', array_map(fn ($name, $value) => "--f-{$name}:{$value}", array_keys(array_filter($layout['colors'])), array_filter($layout['colors'])));

        $bar = $layout['bar'];
        $bar['text'] = strtr($bar['text'], ['{yıl}' => date('Y'), '{yil}' => date('Y'), '{site}' => Site::name()]);
        $bar['links'] = self::resolveLinks($bar['links']);

        return ['columns' => $columns, 'style' => $style, 'colors' => $colors, 'mark' => $layout['mark']['show'] ? $layout['mark']['text'] : '', 'bar' => $bar];
    }

    /** İçeriğin görünen hâli; gösterecek bir şeyi yoksa null. */
    protected static function resolve(array $widget): ?array
    {
        switch ($widget['type']) {
            case 'logo':
                $src = $widget['image'] ? Site::media($widget['image']) : '';
                $size = $src === '' ? null : Ui::size($src);
                $own = $src !== '';
                $src = $own ? $src : Site::logoLight();

                return [
                    'src' => $src,
                    'alt' => $own ? (Site::alt($widget['image']) ?: Site::name()) : Site::name(),
                    'size' => $own ? $size : [640, 227],
                    'style' => $widget['width'] === self::LOGO_WIDTH ? '' : 'width:'.$widget['width'].'px',
                    'url' => $widget['url'] === '' ? '' : SiteNavigation::url($widget['url']),
                ] + $widget;
            case 'text':
                $paragraphs = Ui::lines(preg_split('/\n\s*\n/', $widget['text']));

                return $paragraphs || $widget['title'] !== '' ? ['paragraphs' => $paragraphs] + $widget : null;
            case 'menu':
                $links = self::resolveLinks($widget['links']);

                return $links ? ['links' => $links] + $widget : null;
            case 'products':
                $links = self::productLinks($widget);

                return $links ? ['links' => $links] + $widget : null;
            case 'contact':
                $links = self::contactLinks($widget['items']);

                return $links ? ['links' => $links] + $widget : null;
            default:
                return Site::socials() || Site::chats() ? $widget : null;
        }
    }

    /** @return list<array{label: string, url: string}> */
    protected static function resolveLinks(array $links): array
    {
        $rows = collect($links)->map(fn (array $link) => (new Menu)->forceFill([
            'type' => $link['type'] ?? 'link', 'item_id' => $link['item_id'] ?? null, 'title' => $link['label'], 'url' => $link['url'] ?? '',
        ]));
        Menu::loadItems($rows);

        return $rows->reject(fn (Menu $row) => $row->isItem() && $row->item?->status !== 'active')
            ->map(fn (Menu $row) => ['label' => $row->label(), 'url' => $row->isItem() ? $row->item->url() : SiteNavigation::url($row->url)])
            ->reject(fn (array $link) => SiteNavigation::isUnpublished($link['url']))->values()->all();
    }

    protected static function productLinks(array $widget): array
    {
        $categories = SiteNavigation::products();
        $product = fn (Product $product) => ['label' => $product->name(), 'url' => $product->url()];
        if ($widget['list'] === 'category') {
            return $categories->firstWhere('id', $widget['category_id'])?->activeProducts->map($product)->values()->all() ?? [];
        }
        $out = [];
        foreach ($categories as $i => $category) {
            if ($widget['list'] !== 'products') {
                $out[] = ['label' => $category->menuTitle(), 'url' => $category->url()];
            }
            if ($widget['list'] === 'products' || ($widget['list'] === 'auto' && $i === 0)) {
                array_push($out, ...$category->activeProducts->map($product)->values()->all());
            }
        }

        return $out;
    }

    /** Adres satırının `url`'si boştur, `html`'i satır sonlarını taşır. */
    protected static function contactLinks(array $items): array
    {
        $contact = Site::contact();
        $all = [
            'phone' => $contact['phone'] === '' ? null : ['label' => $contact['phone'], 'url' => $contact['phone_href']],
            'whatsapp' => Site::whatsapp() === '' ? null : ['label' => 'WhatsApp', 'url' => Site::whatsapp()],
            'email' => $contact['email'] === '' ? null : ['label' => $contact['email'], 'url' => 'mailto:'.$contact['email']],
            'address' => $contact['address'] === '' ? null : ['label' => '', 'url' => '', 'html' => Site::address($contact['address'])],
        ];

        return array_values(array_filter(array_map(fn ($item) => $all[$item], $items)));
    }
}
