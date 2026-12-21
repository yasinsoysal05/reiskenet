<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Support\Locales;
use App\Support\MenuLinkStatus;
use App\Support\SiteNavigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Menüler: üst menü, ikincil menü (üst şerit) ve site menüsünün iki sütunu (bkz. Menu::LOCATIONS).
 * Her konum ayrı kaydedilir; tüm konumlar tek seviyelidir (üst menüdeki Ürünler paneli ürün kategorilerinden otomatik oluşur).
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
        $language = Locales::admin();
        $location = $this->location($request);

        $menus = $this->tree($language, $location);

        // Ek dilde bu konumun menüsü henüz yoksa Türkçe menü başlangıç olarak gösterilir (kaydedilene kadar sitede görünmez):
        // bağlantılar o dildeki sayfalara çevrilir, karşılığı olan öğeler o sayfanın başlığını alır.
        $prefilledFrom = null;
        if ($menus->isEmpty() && ! Locales::isBase($language)) {
            $prefilledFrom = Locales::base();
            $translate = function (Menu $menu) use (&$translate, $prefilledFrom, $language): Menu {
                return $this->translated($menu, $prefilledFrom, $language)
                    ->setRelation('children', $menu->children->map(fn (Menu $child) => $translate($child)));
            };
            $menus = $this->tree($prefilledFrom, $location)->map($translate);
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

        // Blog yazılarında kategori yoktur: menü bağlantı seçicisinde kategori listesi çıkmaz.
        $categories = collect();

        $status = new MenuLinkStatus;
        $editorData = $menus->map(fn (Menu $menu) => $this->editorItem($menu, $status))->values();

        return view('admin.menus.edit', [
            'editorData' => $editorData,
            'pages' => $pages->values(),
            'categories' => $categories->values(),
            'language' => $language,
            'prefilledFrom' => $prefilledFrom,
            'location' => $location,
            'locations' => Menu::LOCATIONS,
            'depth' => Menu::DEPTH[$location],
        ]);
    }

    /** Menü ağacı ekranının verisi (öğeler bu veriden çizilir); `status` = bağlantının sitedeki durumu (MenuLinkStatus). */
    protected function editorItem(Menu $menu, MenuLinkStatus $status): array
    {
        return [
            'title' => (string) $menu->title,
            'url' => (string) $menu->url,
            'status' => $status->for($menu->url),
            'children' => $menu->children->map(fn (Menu $child) => [
                'title' => (string) $child->title,
                'url' => (string) $child->url,
                'status' => $status->for($child->url),
            ])->values()->all(),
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
        return Menu::query()
            ->where('language_code', $language)
            ->where('location', $location)
            ->where('parent_id', 0)
            ->orderBy('position')
            ->orderBy('id')
            ->with(['children' => fn ($q) => $q->orderBy('position')->orderBy('id')])
            ->get();
    }

    /** Kaydedilmemiş kopya: adres hedef dildeki karşılığına, başlık (karşılık varsa) onun başlığına çevrilir. */
    protected function translated(Menu $menu, string $from, string $to): Menu
    {
        $copy = $menu->replicate();
        $copy->language_code = $to;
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
        foreach (array_values(array_filter($items, 'is_array')) as $i => $item) {
            $id = $this->insert($item, $language, $location, $parentId, $i + 1);
            if ($id && $depth === 1 && Menu::DEPTH[$location] > 1) {
                $this->insertLevel((array) ($item['children'] ?? []), $language, $location, $id, 2);
            }
        }
    }

    protected function insert(array $item, string $language, string $location, int $parentId, int $position): ?int
    {
        $title = trim((string) ($item['title'] ?? ''));
        if ($title === '') {
            return null;
        }

        $menu = new Menu;
        $menu->language_code = $language;
        $menu->location = $location;
        $menu->title = mb_substr(strip_tags($title), 0, 255);
        $menu->type = 'link';
        $menu->user_id = (int) auth()->id();
        $menu->parent_id = $parentId;
        $menu->position = $position;
        $menu->route_id = 0;
        $menu->url = mb_substr(trim((string) ($item['url'] ?? '')) ?: '#', 0, 255);
        $menu->save();

        return $menu->id;
    }
}
