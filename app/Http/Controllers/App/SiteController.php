<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Meta;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\LanguageVersions;
use App\Support\Locales;
use App\Support\Site;
use App\Support\StructuredData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Ön yüz: tüm içerik adresleri. Dil adresin ilk segmentinden gelir (öneksiz → temel dil, "en" → İngilizce, "ger" → Almanca;
 * önekler panelde Diller ekranından değiştirilir). Adresin gösterdiği içerik Locales::resolve() ile bulunur:
 *
 *   /                               ana sayfa (home tipindeki sayfa); /en, /ger → o dilin ana sayfası
 *   /{sayfa}                        blok tabanlı sayfa (kurumsal sayfa, Ürünler, Blog listesi…)
 *   /urunler/{kategori}             ürün kategorisi (en/de: /en/{kategori})
 *   /urunler/{kategori}/{ürün}      ürün (en/de: /en/product/{ürün})
 *   /blog/{yazı}                    blog yazısı
 *
 * Önekler `paths` tablosundadır (Ayarlar > Kalıcı bağlantılar).
 */
class SiteController extends Controller
{
    public function show(Request $request)
    {
        $path = '/'.trim(rawurldecode($request->path()), '/');
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        $lang = Locales::fromPrefix($segments[0] ?? null) ?? Locales::base();

        // Temel dilin kodu önek olarak yazılmışsa (/tr/...) öneksiz adrese taşınır.
        if (($segments[0] ?? null) === Locales::base() && Locales::fromPrefix(Locales::base()) === null) {
            return redirect('/'.implode('/', array_slice($segments, 1)).$this->query($request), 301);
        }

        Locales::activate($lang);

        if ($path === Locales::home($lang) || $path === '/') {
            $home = Page::query()->where('type', 'home')->where('language_code', $lang)->first();
            if (! $home && ($blog = Site::blogUrl($lang))) {
                return redirect($blog); // yalnızca blogu olan dil
            }
            if (! $home) {
                return $this->notFound($lang);
            }
            $this->ensureVisible($home);

            return $this->page($home, true);
        }

        $item = Locales::resolve($lang, $path);
        if (! $item || (($item->status ?? 'active') !== 'active' && ! auth()->check())) {
            return $this->notFound($lang);
        }

        return match (true) {
            $item instanceof Page => $item->type === 'home' ? redirect(Locales::home($lang), 301) : ($item->type === 'not_found' ? $this->notFound($lang) : $this->page($item)),
            $item instanceof ProductCategory => $this->category($item),
            $item instanceof Product => $this->product($item),
            $item instanceof Post => $this->post($item),
            default => $this->notFound($lang),
        };
    }

    public function page(Page $page, bool $isHome = false)
    {
        return response()->view('site.pages.page', [
            'blocks' => $page->blocks,
            'ctx' => ['page' => $page, 'lang' => $page->language_code],
            'home' => $isHome,
            'meta' => $this->meta($page, $page->title, $isHome),
            'alternates' => Locales::alternates($page),
        ]);
    }

    public function category(ProductCategory $category)
    {
        return response()->view('site.pages.page', [
            'blocks' => $category->blocks,
            'ctx' => ['category' => $category, 'lang' => $category->language_code],
            'meta' => $this->meta($category, $category->title),
            'alternates' => Locales::alternates($category),
        ]);
    }

    public function product(Product $product)
    {
        $product->loadMissing('category');
        $meta = $this->meta($product, $product->title);
        $meta['og_type'] = 'product';
        if ($first = $product->hero()['gallery'][0]['image'] ?? null) {
            $meta['preload'] = Site::media($first);
        }

        return response()->view('site.pages.product', [
            'product' => $product,
            'blocks' => $product->blocks,
            'ctx' => ['product' => $product, 'lang' => $product->language_code],
            'meta' => $meta,
            'alternates' => Locales::alternates($product),
            'bodyClass' => 'has-mbar',
        ]);
    }

    public function post(Post $post)
    {
        // Aynı dilde yazılmış yazılar, liste sırasıyla (Türkçe blogdaki Fransızca yazının komşuları da Fransızcadır).
        $all = Post::query()->live($post->language_code)->with('postslug')->get()
            ->filter(fn (Post $p) => $p->otherLanguage() === $post->otherLanguage())->values();
        $position = fn (Post $p) => $all->search(fn (Post $q) => $q->id === $p->id);
        $index = $position($post);
        $index = $index === false ? -1 : $index;

        // Önceki / sonraki: aynı kategorideki (etiket) komşular; kategoride başka yazı yoksa aynı dildeki komşular.
        // İlgili yazılar: aynı kategoridekiler, bu yazıdan sonrakilerden başlayarak (en çok 3).
        $same = $all->filter(fn (Post $p) => $p->id !== $post->id && (string) $p->tag === (string) $post->tag)->values();
        $neighbours = $index < 0 ? collect() : ($same->isNotEmpty() ? $same : $all->where('id', '!=', $post->id));
        $prev = $neighbours->last(fn (Post $p) => $position($p) < $index);
        $next = $neighbours->first(fn (Post $p) => $position($p) > $index);
        $k = $same->search(fn (Post $p) => $position($p) > $index);
        $k = $k === false ? 0 : $k;
        $related = $same->slice($k)->concat($same->slice(0, $k))->take(3)->values();

        $meta = $this->meta($post, $post->title);
        $meta['og_type'] = 'article';
        $meta['og_image'] = $meta['og_image'] ?: $post->heroUrl() ?: Site::media(Site::setting('site_default_meta_image'));

        return response()->view('site.pages.post', [
            'post' => $post,
            'prev' => $prev,
            'next' => $next,
            'related' => $related,
            'listUrl' => Site::blogUrl($post->language_code) ?: null,
            'contactUrl' => Site::contactUrl($post->language_code),
            'meta' => $meta,
            'alternates' => Locales::alternates($post),
        ]);
    }

    /** "Sayfa bulunamadı": dilin not_found tipindeki sayfası 404 koduyla çizilir. */
    public function notFound(?string $lang = null)
    {
        $lang ??= Locales::current();
        Locales::activate($lang);
        $page = Page::query()->where('type', 'not_found')->whereIn('language_code', [$lang, Locales::base()])
            ->orderByRaw('language_code = ? desc', [$lang])->first();
        if (! $page) {
            abort(404);
        }
        $blocks = $page->blocks;
        $title = $page->title;
        if ($page->language_code !== $lang) {
            // Dilin kendi 404 sayfası yoksa temel dilinki çizilir: hazır metinler o dilde (Dil Metinleri), bağlantılar o dilin sayfalarına.
            $blocks = app(LanguageVersions::class)->translateLinks($blocks ?? [], $page->language_code, $lang);
            $title = __($title);
        }
        $meta = $this->meta($page, $title);
        $meta['canonical'] = '';
        if ($page->language_code !== $lang) {
            $meta = ['title' => $title.' | '.Site::name(), 'description' => '', 'keywords' => '', 'schema' => ''] + $meta;
        }

        return response()->view('site.pages.page', [
            'blocks' => $blocks,
            'ctx' => ['page' => $page, 'lang' => $lang],
            'meta' => $meta + ['noindex' => true],
            'alternates' => [],
        ], 404);
    }

    /** errors/404 görünümü için: tasarımlı 404 sayfasının HTML'i (sayfa yoksa ya da çizilemezse null). */
    public static function notFoundHtml(): ?string
    {
        try {
            $response = app(self::class)->notFound(Locales::fromPrefix((string) request()->segment(1)) ?? Locales::current());

            return $response->getContent();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function ensureVisible(Model $item): void
    {
        if (($item->status ?? 'active') !== 'active' && ! auth()->check()) {
            abort(404);
        }
    }

    protected function query(Request $request): string
    {
        return $request->getQueryString() ? '?'.$request->getQueryString() : '';
    }

    /**
     * Başlık, açıklama, paylaşım görseli ve yapılandırılmış veri. Sayfa ve yazılarda SEO adımındaki değerler (metas tablosu),
     * ürün ve kategorilerde kendi alanları; boşsa "Başlık | Site adı" ve özet.
     */
    protected function meta(Model $item, ?string $title, bool $isHome = false): array
    {
        $siteName = Site::name();
        $seoTitle = '';
        $description = '';
        $keywords = '';
        if (isset($item->meta_id) && $item->meta_id && ($row = Meta::find($item->meta_id))) {
            $seoTitle = trim((string) $row->title);
            $description = trim((string) $row->description);
            $keywords = trim((string) $row->keywords);
        } elseif ($item instanceof Product || $item instanceof ProductCategory) {
            $seoTitle = trim((string) $item->meta_title);
            $description = trim((string) $item->meta_description);
        }
        // Ayarlar › SEO varsayılanları tek dildedir: temel dilde kullanılır, diğer dillerde o dilin site açıklaması geçerlidir.
        $default = fn (string $name) => Locales::isBase($item->language_code) ? trim((string) Site::setting('site_default_meta_'.$name, '')) : '';
        if ($seoTitle === '' && ($isHome || ! $title)) {
            $seoTitle = $default('title');
        }
        if ($seoTitle === '') {
            $seoTitle = $isHome || ! $title ? $siteName : $title.' | '.$siteName;
        }
        if ($description === '') {
            $description = trim(strip_tags((string) ($item->summary ?? '')));
        }
        if ($description === '') {
            $description = $default('description') ?: (string) Site::localized('site_desc', '');
        }

        $image = Site::media($item->banner_image_id ?? null) ?: Site::media($item->cover_image_id ?? null)
            ?: ($item instanceof Post ? '' : Site::media(Site::setting('site_default_meta_image')));

        $meta = [
            'title' => $seoTitle,
            'description' => \Illuminate\Support\Str::limit($description, 300, ''),
            'keywords' => $keywords ?: $default('keywords'),
            'og_image' => $image,
            'canonical' => $isHome ? Locales::home($item->language_code) : Locales::url($item),
        ];

        return $meta + ['schema' => StructuredData::json($item, $meta)];
    }
}
