<?php

namespace App\Http\Controllers\App;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Support\Locales;
use App\Support\PageCache;
use App\Support\PostKind;
use Illuminate\Support\Facades\Cache;

/**
 * /sitemap.xml: dil başına site haritalarının listesi (ana sayfası ya da blogu yayında olan diller).
 * /sitemap-{dil}.xml: o dildeki yayında içerikler; diğer dildeki yayında karşılıkları hreflang olarak eklenir.
 */
class SitemapController extends Controller
{
    public function indexManifest()
    {
        abort_unless(SeoHelper::isSitemapEnabled(), 404);

        $entries = array_map(fn ($lang) => [
            'loc' => url('/sitemap-'.$lang.'.xml'),
            'lastmod' => now()->toAtomString(),
        ], Locales::withContent());

        return response()->view('sitemap.index', ['entries' => $entries])
            ->header('Content-Type', 'text/xml');
    }

    public function index($lang)
    {
        abort_unless(SeoHelper::isSitemapEnabled() && in_array($lang, Locales::withContent(), true), 404);

        // Üretimi pahalıdır (binlerce içerik); içerik değişince PageCache sürümü yenilenir, en geç 1 saat sonra da kendiliğinden.
        $key = 'sitemap:'.$lang.':'.md5(request()->getSchemeAndHttpHost()).':'.PageCache::version();
        $xml = Cache::remember($key, 3600, fn () => view('sitemap.urls', ['sitemap_items' => $this->items($lang)])->render());

        return response($xml, 200, ['Content-Type' => 'text/xml']);
    }

    /** Dildeki yayında içerikler; adresler / hreflang karşılıkları toplu yüklenen ilişkilerle hesaplanır (içerik başına sorgu yok). */
    protected function items(string $lang)
    {
        $relations = [Page::class => ['pageslug'], Post::class => ['postslug', 'category.categoryslug'], Category::class => ['categoryslug'], \App\Models\Product::class => ['category']];
        $published = Locales::withContent();

        // link() üst zincirini gezer: sayfa / kategori üstleri bellekten bağlanır.
        $pages = Page::query()->with('pageslug')->get()->keyBy('id');
        $pages->each(fn (Page $p) => $p->setRelation('parent', $p->parent_id ? $pages->get($p->parent_id) : null));
        $categories = Category::query()->with('categoryslug')->get()->keyBy('id');
        $categories->each(fn (Category $c) => $c->setRelation('parent', $c->parent_id ? $categories->get($c->parent_id) : null));
        $prepare = function ($collection) use ($pages, $categories) {
            $collection->each(function ($item) use ($pages, $categories) {
                if ($item instanceof Page && $item->parent_id) {
                    $item->setRelation('parent', $pages->get($item->parent_id));
                } elseif ($item instanceof Category && $item->parent_id) {
                    $item->setRelation('parent', $categories->get($item->parent_id));
                }
            });

            return $collection;
        };

        $items = collect();
        foreach (Module::where('status', 'active')->where('route_available', true)->get() as $module) {
            $model = Module::getModel($module->type);
            $items = $items->merge($prepare($model->newQuery()->where('status', 'active')->where('language_code', $lang)->with($relations[$model::class] ?? [])->get()));
        }

        // Blog kategorileri kullanılmıyor: site haritasına girmez.
        $items = $items->reject(fn ($item) => $item instanceof Category && $item->type === 'post_category');
        // "Sayfa bulunamadı" sayfası site haritasına girmez.
        $items = $items->reject(fn ($item) => $item instanceof Page && $item->type === 'not_found')->values();

        // Diğer dillerdeki yayında karşılıklar (hreflang): model başına tek sorgu
        $versions = [];
        foreach ($items->groupBy(fn ($item) => $item::class) as $class => $group) {
            $connections = $group->pluck('language_connection_id')->filter()->unique()->values();
            if ($connections->isEmpty()) {
                continue;
            }
            $found = $class::query()->whereIn('language_connection_id', $connections)->where('status', 'active')->whereIn('language_code', $published)->with($relations[$class] ?? [])->get();
            $versions[$class] = $prepare($found)->groupBy('language_connection_id');
        }

        foreach ($items as $item) {
            $item->priority = match (true) {
                $item instanceof Page => $item->type === 'home' ? '1.0' : '0.5',
                $item instanceof \App\Models\Product, $item instanceof \App\Models\ProductCategory => '0.8',
                default => '0.4',
            };
            $item->sitemap_loc = url(Locales::url($item));

            $alternates = [];
            foreach ($versions[$item::class][$item->language_connection_id] ?? [] as $version) {
                $alternates[$version->language_code] = url(Locales::url($version));
            }
            if (count($alternates) > 1 && isset($alternates[Locales::base()])) {
                $alternates['x-default'] = $alternates[Locales::base()];
            }
            $item->sitemap_alternates = count($alternates) > 1 ? $alternates : [];
        }

        return $items;
    }
}
