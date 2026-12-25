<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Locales;
use App\Support\MenuLinkStatus;
use App\Support\SiteNavigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Menüler (bkz. Menu::LOCATIONS): her konum ayrı kaydedilir.
 * Öğeler sayfaya / adrese giden bağlantı ya da Ürünler modülündeki bir ürün / kategoridir (ad ve adres kayıttan gelir).
 * Mega menü iki seviyelidir: kategoriler (sekmeler) ve altlarındaki ürünler. Kaydedilmemişse site otomatik listeyi gösterir.
 */
class AdminMenuController extends Controller
{
    protected function location(Request $request): string
    {
        $location = (string) $request->input('konum', 'primary');

        return array_key_exists($location, Menu::LOCATIONS) ? $location : 'primary';
    }

    public function index(Request $request)
    {
        $this->authorize('view', Menu::class);
        if (in_array($request->input('konum'), Menu::FOOTER_LOCATIONS, true)) {
            return redirect()->route('settings.footer.edit'); // footer menüleri footer düzenleyicisinde
        }
        $language = Locales::admin();
        $location = $this->location($request);

        $menus = $this->tree($language, $location);

        // Ek dilde bu konumun menüsü henüz yoksa Türkçe menü başlangıç olarak gösterilir (kaydedilene kadar sitede görünmez):
        // bağlantılar o dildeki sayfalara çevrilir, karşılığı olan öğeler o sayfanın başlığını alır.
        $prefilledFrom = null;
        if ($menus->isEmpty() && ! Locales::isBase($language)) {
            $prefilledFrom = Locales::base();
            $translate = function (Menu $menu) use (&$translate, $prefilledFrom, $language): ?Menu {
                return $this->translated($menu, $prefilledFrom, $language)
                    ?->setRelation('children', $menu->children->map(fn (Menu $child) => $translate($child))->filter()->values());
            };
            $menus = $this->tree($prefilledFrom, $location)->map($translate)->filter()->values();
        }

        // Mega menü kaydedilmemişse sitedeki otomatik hâli gösterilir: yayındaki kategoriler, ürünleri otomatik.
        $automatic = $location === 'mega' && $menus->isEmpty();
        if ($automatic) {
            $prefilledFrom = null;
            $menus = ProductCategory::query()->active()->lang($language)->orderBy('order')->orderBy('id')->get()
                ->map(fn (ProductCategory $category) => (new Menu)
                    ->forceFill(['type' => 'product_category', 'item_id' => $category->id, 'title' => '', 'auto_children' => true])
                    ->setRelation('item', $category)->setRelation('children', collect()));
        }

        // Soldaki seçici listeleri (bağlantılar sitedeki adreslerle aynı); sayfalar ağaç sırasıyla, girintili.
        // Adres (link()) üst sayfa zincirini gezer: bütün sayfalar tek sorguda alınıp üst ilişkileri bellekten bağlanır (önceden her sayfa için ayrı sorgu: ~480).
        $allRows = Page::query()->where('language_code', $language)->with('pageslug')->orderBy('order')->orderBy('id')->get()->keyBy('id');
        $allRows->each(fn (Page $page) => $page->setRelation('parent', $page->parent_id ? $allRows->get($page->parent_id) : null));
        // Taslak sayfalar da listelenir (işaretli): menüye eklenebilir, sitede yayınlanınca görünür.
        $byParent = $allRows->values()->groupBy(fn (Page $page) => (int) $page->parent_id);
        $pages = collect();
        $walk = function (int $parent, int $depth) use (&$walk, $byParent, &$pages) {
            foreach ($byParent->get($parent, collect()) as $page) {
                $pages->push(['title' => $page->title, 'url' => Locales::url($page), 'depth' => $depth, 'draft' => $page->status !== 'active']);
                $walk($page->id, $depth + 1);
            }
        };
        $walk(0, 0);

        // Ürünler ve kategoriler: hem menüye eklenir hem de mega menüde otomatik sekmelerin listesi bundan çizilir.
        $products = Product::query()->lang($language)->with('category')->orderBy('order')->orderBy('id')->get()
            ->map(fn (Product $product) => $this->reference('product', $product));
        $productCategories = ProductCategory::query()->lang($language)->orderBy('order')->orderBy('id')->get()
            ->map(fn (ProductCategory $category) => $this->reference('product_category', $category));

        // Blog yazılarında kategori yoktur: menü bağlantı seçicisinde kategori listesi çıkmaz.
        $categories = collect();

        $status = new MenuLinkStatus;
        $editorData = $menus->map(fn (Menu $menu) => $this->editorItem($menu, $status))->filter()->values();

        return view('admin.menus.edit', [
            'editorData' => $editorData,
            'pages' => $pages->values(),
            'categories' => $categories->values(),
            'products' => $products->values(),
            'productCategories' => $productCategories->values(),
            'automatic' => $automatic,
            'language' => $language,
            'prefilledFrom' => $prefilledFrom,
            'location' => $location,
            'locations' => Menu::LOCATIONS,
            'depth' => Menu::DEPTH[$location],
        ]);
    }

    /** Menü ağacı ekranının verisi (öğeler bu veriden çizilir); `status` = bağlantının sitedeki durumu (MenuLinkStatus). */
    protected function editorItem(Menu $menu, MenuLinkStatus $status): ?array
    {
        if ($menu->isItem()) {
            if (! $menu->item) {
                return null; // kalıcı olarak silinmiş ürün / kategori
            }
            $data = ['title' => (string) $menu->title, 'ref' => $this->reference($menu->type, $menu->item), 'auto' => $menu->auto_children];
        } else {
            $data = ['title' => (string) $menu->title, 'url' => (string) $menu->url, 'status' => $status->for($menu->url)];
        }
        $children = $menu->relationLoaded('children') ? $menu->children : collect();

        return $data + ['children' => $children->map(fn (Menu $child) => $this->editorItem($child, $status))->filter()->values()->all()];
    }

    /** Menü ekranında bir ürünün / kategorinin bilgisi. `state`: active | draft | trashed (son ikisi sitede gizli). */
    protected function reference(string $type, Product|ProductCategory $item): array
    {
        $product = $item instanceof Product;

        return [
            'type' => $type,
            'id' => $item->id,
            'name' => $product ? $item->name() : $item->menuTitle(),
            'url' => $item->url(),
            'image' => $product ? $item->coverUrl() : '',
            'note' => $product ? (string) $item->menu_note : '',
            'category' => $product ? $item->product_category_id : null,
            'in_menu' => $product && $item->show_in_menu,
            'state' => $item->trashed() ? 'trashed' : ($item->status === 'active' ? 'active' : 'draft'),
            'edit' => $item->trashed() ? '' : route($product ? 'products.edit' : 'product-categories.edit', $item->id),
        ];
    }

    /** Editörde adres değişince öğenin durumu yeniden sorulur (taslak sayfa, eski adres…). */
    public function linkStatus(Request $request)
    {
        $this->authorize('view', Menu::class);
        $urls = array_slice(array_values(array_filter((array) $request->input('urls', []), 'is_string')), 0, 200);
        $status = new MenuLinkStatus;

        return response()->json(['items' => array_map(fn (string $url) => ['url' => $url] + $status->for($url), $urls)]);
    }

    protected function tree(string $language, string $location)
    {
        $menus = Menu::query()
            ->where('language_code', $language)
            ->where('location', $location)
            ->where('parent_id', 0)
            ->orderBy('position')
            ->orderBy('id')
            ->with(['children' => fn ($q) => $q->orderBy('position')->orderBy('id')])
            ->get();
        Menu::loadItems($menus->concat($menus->flatMap->children)->toBase(), true);

        return $menus;
    }

    /** Kaydedilmemiş kopya: adres hedef dildeki karşılığına, başlık (karşılık varsa) onun başlığına çevrilir. Dil sürümü olmayan ürün / kategori alınmaz. */
    protected function translated(Menu $menu, string $from, string $to): ?Menu
    {
        $copy = $menu->replicate();
        $copy->language_code = $to;
        if ($menu->isItem()) {
            $version = $menu->item ? Locales::versions($menu->item)->get($to) : null;

            return $version ? $copy->forceFill(['item_id' => $version->id, 'title' => ''])->setRelation('item', $version) : null;
        }
        $copy->url = Locales::translateUrl($menu->url, $from, $to);
        if ($menu->url !== '/' && ! str_starts_with((string) $menu->url, '/#') && ($version = Locales::counterpart($menu->url, $from, $to))) {
            $copy->title = $version->title;
        }

        return $copy;
    }

    public function store(Request $request)
    {
        $this->authorize('create', Menu::class);

        $items = json_decode((string) $request->input('menu_json', '[]'), true);
        if (! is_array($items)) {
            return back()->with('error', 'Menü okunamadı, lütfen tekrar deneyin.');
        }

        $language = Locales::admin();
        $location = $this->location($request);
        DB::transaction(function () use ($items, $language, $location) {
            Menu::query()->where('language_code', $language)->where('location', $location)->forceDelete();
            $this->insertLevel($items, $language, $location, 0, 1);
        });
        SiteNavigation::flush();

        return redirect()->route('menus.index', ['konum' => $location])->with('success', 'Menü kaydedildi.');
    }

    /** Ana öğeler (1. seviye) ve izin verilen konumlarda alt öğeleri (2. seviye). */
    protected function insertLevel(array $items, string $language, string $location, int $parentId, int $depth): void
    {
        $seen = [];
        foreach (array_values(array_filter($items, 'is_array')) as $i => $item) {
            if ($location === 'mega') {
                // Sekmeler yalnızca kategori, altları yalnızca ürün olabilir; aynı kayıt bir listede iki kez yer almaz.
                $key = (int) ($item['item_id'] ?? 0);
                if (($item['type'] ?? '') !== ($depth === 1 ? 'product_category' : 'product') || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
            }
            $id = $this->insert($item, $language, $location, $parentId, $i + 1);
            if ($id && $depth === 1 && Menu::DEPTH[$location] > 1 && empty($item['auto'])) {
                $this->insertLevel((array) ($item['children'] ?? []), $language, $location, $id, 2);
            }
        }
    }

    protected function insert(array $item, string $language, string $location, int $parentId, int $position): ?int
    {
        $title = trim((string) ($item['title'] ?? ''));
        $type = (string) ($item['type'] ?? 'link');
        $record = null;
        if ($model = Menu::ITEM_TYPES[$type] ?? null) {
            // Çöp kutusundaki kayıt da korunur: geri alınınca menüde yeniden görünür.
            $record = $model::withTrashed()->where('language_code', $language)->find((int) ($item['item_id'] ?? 0));
        }
        if (! $record && ($model || $title === '')) {
            return null;
        }

        $menu = new Menu;
        $menu->language_code = $language;
        $menu->location = $location;
        $menu->title = mb_substr(strip_tags($title), 0, 255);
        $menu->type = $record ? $type : 'link';
        $menu->item_id = $record?->id;
        $menu->auto_children = $location === 'mega' && $parentId === 0 && ! empty($item['auto']);
        $menu->user_id = (int) auth()->id();
        $menu->parent_id = $parentId;
        $menu->position = $position;
        $menu->route_id = 0;
        $menu->url = mb_substr($record ? $record->url() : (trim((string) ($item['url'] ?? '')) ?: '#'), 0, 255);
        $menu->save();

        return $menu->id;
    }
}
