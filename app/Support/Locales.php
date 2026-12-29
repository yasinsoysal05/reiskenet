<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use App\Models\Category;
use App\Models\Language;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Site dilleri panelden yönetilir (Ayarlar › Diller, `languages` tablosu): temel dil adreslerde öneksizdir,
 * diğerleri kendi önekleriyle yayınlanır (İngilizce /en, Almanca /de).
 *
 * - Ön yüzde dil, adresin ilk segmentinden (dilin öneki) belirlenir.
 * - Bir içeriğin diğer dildeki karşılığı language_connection_id ile bağlanır (temel dildeki kaydın id'si grup numarasıdır).
 * - Panelde düzenlenen içerik dili oturumdaki "content_locale" değeridir (üst bardaki dil seçici).
 * - Arayüz metinleri (__('...')) panelden düzenlenir: App\Support\DatabaseTranslationLoader.
 */
class Locales
{
    /** Panelde (Türkçe arayüz) bilinen dil adları; listede olmayan dil kendi adıyla gösterilir. */
    public const ADMIN_NAMES = ['tr' => 'Türkçe', 'de' => 'Almanca', 'en' => 'İngilizce', 'fr' => 'Fransızca', 'ru' => 'Rusça', 'ar' => 'Arapça', 'es' => 'İspanyolca', 'it' => 'İtalyanca', 'hr' => 'Hırvatça'];

    /** @var array<string, array{code: string, prefix: string, title: string, locale: string, flag: string, base: bool}>|null */
    protected static ?array $rows = null;

    /** @var list<string>|null */
    protected static ?array $published = null;

    /** Etkin diller (kod => satır), temel dil önce, sonra panelde verilen sıra. */
    public static function rows(): array
    {
        if (static::$rows === null) {
            static::$rows = Cache::rememberForever('locales:rows:'.PageCache::version(), function () {
                try {
                    $languages = Language::query()->where('is_active', true)->orderByDesc('base')->orderBy('order')->orderBy('id')->get();
                } catch (\Throwable) {
                    $languages = collect();
                }
                $rows = [];
                foreach ($languages as $language) {
                    $code = (string) $language->language_code;
                    $rows[$code] = [
                        'code' => $code,
                        'prefix' => trim((string) ($language->prefix ?: $code), '/'),
                        'title' => (string) ($language->title ?: strtoupper($code)),
                        'locale' => (string) ($language->locale ?: $code.'_'.strtoupper($code)),
                        'flag' => (string) ($language->flag ?: $code),
                        'base' => (bool) $language->base,
                    ];
                }

                return $rows ?: ['tr' => ['code' => 'tr', 'prefix' => 'tr', 'title' => 'Türkçe', 'locale' => 'tr_TR', 'flag' => 'tr', 'base' => true]];
            });
        }

        return static::$rows;
    }

    /** Etkin dil kodları, temel dil önce. */
    public static function all(): array
    {
        return array_keys(self::rows());
    }

    public static function base(): string
    {
        foreach (self::rows() as $code => $row) {
            if ($row['base']) {
                return $code;
            }
        }

        return array_key_first(self::rows()) ?? 'tr';
    }

    public static function exists(?string $code): bool
    {
        return $code !== null && isset(self::rows()[$code]);
    }

    /** Ön yüzde şu an gösterilen dil. */
    public static function current(): string
    {
        $locale = app()->getLocale();

        return self::exists($locale) ? $locale : self::base();
    }

    public static function isBase(?string $code = null): bool
    {
        return ($code ?? self::current()) === self::base();
    }

    /** Adres öneki: temel dilde boş, diğerlerinde dilin öneki ("en", "de"). */
    public static function prefix(?string $code = null): string
    {
        $code ??= self::current();

        return self::isBase($code) ? '' : (self::rows()[$code]['prefix'] ?? $code);
    }

    /** Önekten dil kodu ("en" → "en", "de" → "de"; kod ile önek farklı olabilir); bilinmeyen önekte null. */
    public static function fromPrefix(?string $segment): ?string
    {
        if ($segment === null || $segment === '') {
            return null;
        }
        foreach (self::rows() as $code => $row) {
            if (! $row['base'] && $row['prefix'] === $segment) {
                return $code;
            }
        }

        return null;
    }

    /** Dilin ana sayfa adresi: "/" ya da "/en". */
    public static function home(?string $code = null): string
    {
        $prefix = self::prefix($code);

        return $prefix === '' ? '/' : '/'.$prefix;
    }

    /** Dilin kendi dilindeki adı (ön yüzdeki dil seçici). */
    public static function name(string $code): string
    {
        return self::rows()[$code]['title'] ?? strtoupper($code);
    }

    /** Dilin Türkçe adı (panel). */
    public static function adminName(string $code): string
    {
        return self::ADMIN_NAMES[$code] ?? self::name($code);
    }

    /** Open Graph yerel adı (tr_TR). */
    public static function og(?string $code = null): string
    {
        $code ??= self::current();

        return self::rows()[$code]['locale'] ?? 'tr_TR';
    }

    /** Dil seçicideki bayrak sınıfı (tr, en, de…). */
    public static function flag(string $code): string
    {
        return self::rows()[$code]['flag'] ?? $code;
    }

    /** Adresin ilk segmentinden dil: /en/... → en, /de/... → de, diğerleri → temel dil. */
    public static function fromSegment(?string $segment): string
    {
        return self::fromPrefix($segment) ?? self::base();
    }

    /** Ana sayfası yayında olan diller (ön yüzdeki dil seçicide gösterilir). */
    public static function published(): array
    {
        return static::$published ??= Page::query()
            ->where('type', 'home')
            ->where('status', 'active')
            ->whereIn('language_code', self::all())
            ->pluck('language_code')
            ->unique()
            ->sortBy(fn ($code) => array_search($code, self::all(), true))
            ->values()
            ->all();
    }

    /** Dilin yayında ana sayfası var mı? Yalnızca blogu olan dillerde (Fransızca, Rusça…) yoktur. */
    public static function hasHome(?string $code = null): bool
    {
        return in_array($code ?? self::current(), self::published(), true);
    }

    /** Yalnızca blogu olan dilde menü, ürün ve iletişim bağlantılarının gittiği dil (İngilizce, yoksa temel dil); diğerlerinde kendisi. */
    public static function fallback(?string $code = null): string
    {
        $code ??= self::current();

        return self::hasHome($code) ? $code : (self::hasHome('en') ? 'en' : self::base());
    }

    /** Site haritası olan diller: ana sayfası ya da blog listesi yayında olanlar. */
    public static function withContent(): array
    {
        $codes = Page::query()->whereIn('type', ['home', 'post_list'])->where('status', 'active')->pluck('language_code')->unique()->all();

        return array_values(array_filter(self::all(), fn ($code) => in_array($code, $codes, true)));
    }

    /** Panelde düzenlenen içerik dili (üst bardaki "İçerik dili" seçici). */
    public static function admin(): string
    {
        $code = session('content_locale');

        return self::exists($code) ? $code : self::base();
    }

    /**
     * Bir içeriğin tüm dillerdeki karşılıkları (taslaklar dahil), dil koduna göre.
     *
     * @return Collection<string, Model>
     */
    public static function versions(Model $item): Collection
    {
        $group = $item->language_connection_id ?: null;
        if (! $group) {
            return collect([$item->language_code => $item]);
        }

        return $item::query()->where('language_connection_id', $group)->get()->keyBy('language_code');
    }

    /** Blog kategorisi adresinin (slug) başka dildeki karşılığı; karşılığı yoksa aynen döner. */
    public static function translateCategorySlug(string $slug, string $from, string $to): string
    {
        $category = Category::query()
            ->where('type', 'post_category')
            ->where('language_code', $from)
            ->whereHas('categoryslug', fn ($q) => $q->where('url', $slug))
            ->first();

        return $category ? (self::versions($category)->get($to)?->categoryslug?->url ?? $slug) : $slug;
    }

    /**
     * Ön yüzdeki dil seçici ve hreflang için: dil kodu => adres (yalnızca sitesi yayında olan diller).
     * Karşılığı yayında olmayan dillerde o dilin ana sayfası verilir ve exact=false olur (hreflang'e yazılmaz).
     * Ana sayfası olmayan dil (yalnızca blog) sadece içeriğin o dilde karşılığı varsa listelenir.
     *
     * @return array<string, array{url: string, exact: bool}>
     */
    public static function alternates(?Model $item = null): array
    {
        $current = self::current();
        $versions = $item && ($item->language_connection_id ?? null) ? self::versions($item) : collect();
        $codes = array_values(array_filter(self::all(), fn ($code) => $code === $current || self::hasHome($code)
            || ($versions->has($code) && ($versions[$code]->status ?? 'active') === 'active')));

        $out = [];
        foreach ($codes as $code) {
            $exact = false;
            $url = self::home($code);
            if (! $item) {
                $exact = $code === $current;
                $url = $exact ? '/'.ltrim(request()->path(), '/') : $url;
            } elseif ($item instanceof Page && $item->type === 'home') {
                $exact = true;
            } elseif (($item->language_code ?? null) === $code) {
                $url = self::url($item);
                $exact = true;
            } elseif (($version = $versions->get($code)) && ($version->status ?? 'active') === 'active') {
                $url = self::url($version);
                $exact = true;
            }
            $out[$code] = ['url' => $url, 'exact' => $exact];
        }

        return $out;
    }

    /** Modelin ön yüz adresi ("/en/products/..."); ana sayfa için dilin kökü. */
    public static function url(Model $item): string
    {
        if ($item instanceof Page && $item->type === 'home') {
            return self::home($item->language_code);
        }
        try {
            return '/'.ltrim((string) $item->link(), '/');
        } catch (\Throwable) {
            return self::home($item->language_code ?? null);
        }
    }

    /** Ön yüz şablonlarının dili (panel önizlemesi içeriğin dilinde çizilir). */
    public static function activate(string $code): void
    {
        $code = self::exists($code) ? $code : self::base();
        app()->setLocale($code);
        \Carbon\Carbon::setLocale($code);
    }

    /** @var array<string, array<string, Model>> dil => [adres => içerik] */
    protected static array $urlMaps = [];

    /**
     * Site içi bir bağlantıyı başka dildeki karşılığına çevirir ("/urunler/x#y" → "/en/product/x#y").
     * Karşılığı (taslak da olsa) yoksa bağlantı olduğu gibi döner. Dış adresler, tel:, mailto: ve "#..." dokunulmadan kalır.
     */
    public static function translateUrl(?string $url, string $from, string $to): string
    {
        $url = trim((string) $url);
        if ($url === '' || $from === $to || str_starts_with($url, '#') || preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $url)) {
            return $url;
        }

        [$rest, $fragment] = array_pad(explode('#', $url, 2), 2, null);
        [$path, $query] = array_pad(explode('?', $rest, 2), 2, null);
        $path = '/'.trim($path, '/');
        $suffix = ($query !== null ? '?'.$query : '').($fragment !== null ? '#'.$fragment : '');

        if ($path === self::home($from)) {
            return self::home($to).$suffix;
        }

        $version = self::counterpart($path, $from, $to);

        return $version ? self::url($version).$suffix : $url;
    }

    /** Site içi adresin gösterdiği içeriğin diğer dildeki karşılığı (taslaklar dahil). */
    public static function counterpart(?string $url, string $from, string $to): ?Model
    {
        $path = '/'.trim((string) strtok((string) strtok(trim((string) $url), '#'), '?'), '/');
        $item = self::urlMap($from)[$path] ?? null;

        return $item ? self::versions($item)->get($to) : null;
    }

    /** Ön yüz adresinin ("/en/product/x") o dildeki içeriği (taslaklar dahil); yoksa null. */
    public static function resolve(string $lang, string $path): ?Model
    {
        $path = '/'.trim($path, '/');
        $map = self::urlMap($lang);

        return $map[$path] ?? $map[mb_strtolower($path)] ?? null;
    }

    /** @return array<string, Model> */
    protected static function urlMap(string $lang): array
    {
        if (! isset(static::$urlMaps[$lang])) {
            $map = [];
            $sources = [
                Page::query()->where('language_code', $lang)->with(['pageslug', 'parent.pageslug']),
                Category::query()->where('language_code', $lang)->with('categoryslug'),
                Post::query()->where('language_code', $lang)->with(['postslug', 'category.categoryslug']),
                \App\Models\ProductCategory::query()->where('language_code', $lang),
                \App\Models\Product::query()->where('language_code', $lang)->with('category'),
            ];
            foreach ($sources as $query) {
                foreach ($query->get() as $item) {
                    try {
                        $map[self::url($item)] ??= $item;
                    } catch (\Throwable) {
                        // Adresi çıkarılamayan (slug kaydı eksik) içerik eşlenmez.
                    }
                }
            }
            static::$urlMaps[$lang] = $map;
        }

        return static::$urlMaps[$lang];
    }

    /** Ön yüz için desteklenen modeller (panelde "dil sürümleri" çubuğu). */
    public static function modelFor(string $type): ?string
    {
        return [
            'page' => Page::class,
            'category' => Category::class,
            'post' => Post::class,
            'product' => \App\Models\Product::class,
            'product_category' => \App\Models\ProductCategory::class,
        ][$type] ?? null;
    }

    /** İstek boyunca tutulan değerleri sıfırlar (testler / komutlar). */
    public static function flush(): void
    {
        static::$rows = null;
        static::$published = null;
        static::$urlMaps = [];
        PageCache::flush(); // istekler arası dil önbelleği + saklı sayfalar
    }
}
