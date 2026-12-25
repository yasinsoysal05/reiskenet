<?php

namespace App\Support;

use App\Models\Menu;
use Illuminate\Support\Str;

/**
 * Menüler (Admin > Düzenler > Menüler). Footer ayrı düzenlenir: FooterLayout (Ayarlar › Footer).
 *
 * Menü konumları (Menu::LOCATIONS): ana menü (hamburger) ve mega menü.
 * Menü öğesi bir ürüne / kategoriye bağlıysa ad ve adres kayıttan gelir; kayıt taslaksa ya da silindiyse öğe gizlenir.
 * Görselli ürün paneli (mega menü): megaMenu() — panelde seçilen kategoriler ve ürünler, seçim yoksa otomatik liste.
 * Footer'daki ürün listeleri ve form ürün listesi Ürünler modülünden otomatik gelir: products().
 */
class SiteNavigation
{
    /** @var array<string, list<array>> */
    protected static array $memo = [];

    /** @var array<string, true>|null Yayında olmayan (taslak) sayfaların adresleri ("/sss", "/de/…"); menü ve footer bağlantıları bunları göstermez. */
    protected static ?array $unpublished = null;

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
        Menu::loadItems($rows);
        $rows = $rows->reject(fn (Menu $row) => $row->isItem() && $row->item?->status !== 'active');
        $byParent = $rows->groupBy(fn ($row) => (int) ($row->parent_id ?? 0));

        $items = [];
        foreach ($byParent->get(0, collect()) as $row) {
            $url = self::rowUrl($row);
            $childRows = $byParent->get((int) $row->id, collect());
            $children = $childRows
                ->reject(fn ($child) => self::isUnpublished(self::rowUrl($child)))
                ->map(function ($child) {
                    $url = self::rowUrl($child);

                    return ['label' => $child->label(), 'url' => $url, 'current' => self::isCurrent($url)];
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
                'label' => $row->label(),
                'url' => $url,
                'current' => self::isCurrent($url),
                'children' => $children,
                // Üst öğenin sayfası alt öğelerden biri olarak zaten listede (ör. "Partner Üniversitelerimiz"): açılır listede iki kez yazılmasın.
                'repeated' => $url !== '#' && collect($children)->contains(fn ($child) => self::samePath($child['url'], $url)),
            ];
        }

        return static::$memo[$key] = $items;
    }

    /** Menü satırının adresi: ürüne / kategoriye bağlı öğede kaydın güncel adresi. */
    protected static function rowUrl(Menu $row): string
    {
        return $row->isItem() && $row->item ? $row->item->url() : self::url($row->url);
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
     * Yayındaki ürün kategorileri ve ürünleri (sıralı), şu anki dilde (yalnızca bloglu dilde İngilizceleri).
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\ProductCategory>
     */
    public static function products(?string $lang = null): \Illuminate\Support\Collection
    {
        $lang ??= Locales::fallback();

        return static::$products[$lang] ??= \App\Models\ProductCategory::query()
            ->where('language_code', $lang)->where('status', 'active')
            ->with(['activeProducts' => fn ($q) => $q->with('category')])
            ->orderBy('order')->orderBy('id')->get();
    }

    /** @var array<string, list<array>> */
    protected static array $mega = [];

    /**
     * Mega menü (görselli ürün paneli), şu anki dilde. Panelde (Menüler › Mega menü) kaydedilmişse oradaki kategoriler ve ürünler,
     * kaydedilmemişse yayındaki bütün kategoriler. Ürünleri elle seçilmemiş kategoride "menüde göster" açık ürünler sırayla gelir.
     *
     * @return list<array{category: \App\Models\ProductCategory, label: string, products: list<array{product: \App\Models\Product, label: string}>}>
     */
    public static function megaMenu(): array
    {
        $lang = Locales::fallback();
        if (isset(static::$mega[$lang])) {
            return static::$mega[$lang];
        }

        $categories = self::products($lang)->keyBy('id');
        \App\Models\Media::preloadImageUrls($categories->flatMap->activeProducts->pluck('cover_image_id')->filter());
        $auto = fn (\App\Models\ProductCategory $category) => $category->activeProducts->where('show_in_menu', true)
            ->map(fn ($product) => ['product' => $product, 'label' => $product->name()])->values()->all();

        $rows = Menu::query()->where('language_code', $lang)->where('location', 'mega')->orderBy('position')->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return static::$mega[$lang] = $categories
                ->map(fn ($category) => ['category' => $category, 'label' => $category->menuTitle(), 'products' => $auto($category)])->values()->all();
        }

        Menu::loadItems($rows);
        $byParent = $rows->groupBy(fn (Menu $row) => (int) $row->parent_id);
        $tabs = [];
        foreach ($byParent->get(0, collect()) as $row) {
            $category = $row->type === 'product_category' ? $categories->get($row->item_id) : null;
            if (! $category) {
                continue; // taslak ya da silinmiş kategori
            }
            $tabs[] = [
                'category' => $category,
                'label' => $row->label(),
                'products' => $row->auto_children ? $auto($category) : $byParent->get((int) $row->id, collect())
                    ->filter(fn (Menu $child) => $child->type === 'product' && $child->item?->status === 'active')
                    ->map(fn (Menu $child) => ['product' => $child->item, 'label' => $child->label()])->values()->all(),
            ];
        }

        return static::$mega[$lang] = $tabs;
    }

    /** Ürünler liste sayfasının adresi (menüde alt kategorileri açılan öğe). */
    public static function productsUrl(?string $lang = null): string
    {
        $lang ??= Locales::current();
        $page = \App\Models\Page::query()->where('language_code', $lang)->where('type', 'product_list')->where('status', 'active')->first();

        return $page ? Locales::url($page) : (Locales::fallback($lang) !== $lang ? self::productsUrl(Locales::fallback($lang)) : '');
    }

    /** Test ve komutlar için hafızayı sıfırlar. */
    public static function flush(): void
    {
        static::$memo = [];
        static::$unpublished = null;
        static::$products = [];
        static::$mega = [];
        PageCache::flush(); // komutların sessiz kayıtlarından sonra saklı ziyaretçi sayfaları da yenilensin
    }
}
