<?php

namespace App\Support;

use App\Models\Menu;
use Illuminate\Support\Str;

/**
 * Menüler (Admin > Düzenler > Menüler) ve footer içeriği (Admin > Düzenler > Alt Bant).
 *
 * Menü konumları (Menu::LOCATIONS): ana menü (hamburger), footer "Kurumsal" sütunu ve footer alt satırı.
 * Ürün kategorileri ve ürünler (menüdeki görselli ürün paneli, footer "Ürünler" sütunu, form ürün listesi)
 * Ürünler modülünden otomatik gelir: products().
 */
class SiteNavigation
{
    /** @var array<string, list<array>> */
    protected static array $memo = [];

    /** @var array<string, true>|null Yayında olmayan (taslak) sayfaların adresleri ("/sss", "/de/…"); menü ve footer bağlantıları bunları göstermez. */
    protected static ?array $unpublished = null;

    /** Panel önizlemesinde kaydedilmemiş footer blokları. */


    /**
     * Bir konumun menüsü: ana öğeler ve (varsa) alt öğeleri.
     *
     * @return list<array{label: string, url: string, current: bool, repeated: bool, children: list<array{label: string, url: string, current: bool}>}>
     */
    public static function menu(string $location): array
    {
        $key = $location.'|'.Locales::current();
        if (isset(static::$memo[$key])) {
            return static::$memo[$key];
        }

        $rows = Menu::query()
            ->where('language_code', Locales::current())
            ->where('location', $location)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        $byParent = $rows->groupBy(fn ($row) => (int) ($row->parent_id ?? 0));

        $items = [];
        foreach ($byParent->get(0, collect()) as $row) {
            $url = self::url($row->url);
            $childRows = $byParent->get((int) $row->id, collect());
            $children = $childRows
                ->reject(fn ($child) => self::isUnpublished(self::url($child->url)))
                ->map(function ($child) {
                    $url = self::url($child->url);

                    return ['label' => (string) $child->title, 'url' => $url, 'current' => self::isCurrent($url)];
                })->values()->all();
            if (self::isUnpublished($url)) {
                // Üst öğenin sayfası taslak ama yayında alt öğeleri var: grup kaybolmasın, bağlantısız başlık ("#") olarak kalsın
                // (sayfa yayınlanınca bağlantı kendiliğinden görünür). Alt öğesi de yoksa eskisi gibi tamamen gizlenir.
                if ($children === []) {
                    continue;
                }
                $url = '#';
            }
            if ($url === '#' && $children === [] && $childRows->isNotEmpty()) {
                continue; // bağlantısız grup başlığının alt öğelerinin hepsi taslak: tıklanmayan boş başlık kalmasın
            }
            $items[] = [
                'label' => (string) $row->title,
                'url' => $url,
                'current' => self::isCurrent($url),
                'children' => $children,
                // Üst öğenin sayfası alt öğelerden biri olarak zaten listede (ör. "Partner Üniversitelerimiz"): açılır listede iki kez yazılmasın.
                'repeated' => $url !== '#' && collect($children)->contains(fn ($child) => self::samePath($child['url'], $url)),
            ];
        }

        return static::$memo[$key] = $items;
    }

    /** İki bağlantı aynı yola mı gidiyor (sondaki "/" ve sorgu farkı önemsiz; dış adresler olduğu gibi karşılaştırılır). */
    public static function samePath(string $a, string $b): bool
    {
        if (preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $a) || preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $b)) {
            return rtrim($a, '/') === rtrim($b, '/');
        }

        return '/'.trim((string) parse_url($a, PHP_URL_PATH), '/') === '/'.trim((string) parse_url($b, PHP_URL_PATH), '/');
    }

    /** Adres, açık sayfanın adresi mi (alt sayfalar da etkin sayılır; ana sayfa yalnızca kendisi). */
    public static function isCurrent(string $url): bool
    {
        if ($url === '' || $url === '#' || preg_match('#^([a-z][a-z0-9+.-]*:|//|\#)#i', $url)) {
            return false;
        }
        $path = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        $now = '/'.trim(rawurldecode(request()->path()), '/');
        if ($path === Locales::home() || $path === '/') {
            return $now === $path;
        }

        return $now === $path || str_starts_with($now, $path.'/');
    }

    /** Bağlantı, yayında olmayan (taslak) bir sayfaya mı gidiyor? Dış bağlantılar ve dosyalar etkilenmez. */
    public static function isUnpublished(string $url): bool
    {
        if ($url === '' || preg_match('#^([a-z][a-z0-9+.-]*:|//|\#)#i', $url)) {
            return false;
        }
        if (self::$unpublished === null) {
            self::$unpublished = [];
            foreach (\App\Models\Page::query()->where('status', '!=', 'active')->with(['pageslug', 'parent.pageslug'])->get() as $page) {
                if ($page->pageslug) {
                    self::$unpublished['/'.trim($page->link(), '/')] = true;
                }
            }
        }

        return isset(self::$unpublished['/'.trim((string) parse_url($url, PHP_URL_PATH), '/')]);
    }

    /** Menüde/bloklarda girilen bağlantıyı tarayıcı adresine çevirir. */
    public static function url(?string $url): string
    {
        // Sondaki boşluk (kopyala-yapıştır; "%20" olarak kodlanmış hâli de) adresin parçası değildir.
        $url = trim(preg_replace('~(?:%20|%C2%A0|\x{a0})+$~iu', '', trim((string) $url)));
        if ($url === '') {
            return '#';
        }
        if (Str::startsWith($url, ['http://', 'https://', '//', '#', 'tel:', 'mailto:', '/'])) {
            return $url;
        }

        return '/'.$url;
    }

    /** @var array<string, \Illuminate\Support\Collection> */
    protected static array $products = [];

    /**
     * Yayındaki ürün kategorileri ve ürünleri (sıralı), şu anki dilde.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\ProductCategory>
     */
    public static function products(?string $lang = null): \Illuminate\Support\Collection
    {
        $lang ??= Locales::current();

        return static::$products[$lang] ??= \App\Models\ProductCategory::query()
            ->where('language_code', $lang)->where('status', 'active')
            ->with(['activeProducts' => fn ($q) => $q->with('category')])
            ->orderBy('order')->orderBy('id')->get();
    }

    /** Ürünler liste sayfasının adresi (menüde alt kategorileri açılan öğe). */
    public static function productsUrl(?string $lang = null): string
    {
        $lang ??= Locales::current();
        $page = \App\Models\Page::query()->where('language_code', $lang)->where('type', 'product_list')->where('status', 'active')->first();

        return $page ? Locales::url($page) : '';
    }

    /** Test ve komutlar için hafızayı sıfırlar. */
    public static function flush(): void
    {
        static::$memo = [];
        static::$unpublished = null;
        static::$products = [];
        PageCache::flush(); // komutların sessiz kayıtlarından sonra saklı ziyaretçi sayfaları da yenilensin
    }
}
