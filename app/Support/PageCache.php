<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Ziyaretçi sayfa önbelleği yardımcıları (bkz. config/pagecache.php, App\Http\Middleware\CacheGuestPages).
 * Girdi: (alan adı + yol + izinli sorgu) anahtarı; sürüm değeri girdinin içinde saklanır, içerik değişince sürüm yenilenir
 * ve eski girdiler bir sonraki istekte üzerine yazılır (eski sürümler dosya olarak birikmez).
 */
final class PageCache
{
    /** CSRF belirteci kayıt sırasında bununla değişir, sunarken ziyaretçinin kendi belirteci konur. */
    public const TOKEN = '__PAGECACHE_CSRF__';

    public const VERSION_KEY = 'pagecache:version';

    /** Arka planda yenileme alt isteği sürerken true: önbelleği atlayıp sayfayı üretir ve saklar (dışarıdan tetiklenemez, başlık değil süreç bayrağı). */
    public static bool $refreshing = false;

    /** Kaydı sayfanın çıktısını değiştiren modeller (başvuru, bildirim, kullanıcı gibi ziyaretçi kayıtları dışarıda). */
    public const CONTENT_MODELS = [
        \App\Models\Page::class, \App\Models\Post::class, \App\Models\Category::class, \App\Models\Menu::class, \App\Models\Footer::class,
        \App\Models\Media::class, \App\Models\Setting::class, \App\Models\SocialMedia::class, \App\Models\Language::class, \App\Models\Path::class,
        \App\Models\Pageslug::class, \App\Models\Postslug::class, \App\Models\Categoryslug::class, \App\Models\Redirect::class, \App\Models\Meta::class,
        \App\Models\Module::class, \App\Models\Product::class, \App\Models\ProductCategory::class, \App\Models\Translation::class,
    ];

    public static function enabled(): bool
    {
        return (bool) config('pagecache.enabled');
    }

    /** Kopyanın geçerlilik süresi: yapılandırılan süre ya da (tarihe bağlı içerik için) bir sonraki gece yarısına kadar, hangisi önceyse. */
    public static function ttl(): int
    {
        $untilMidnight = now()->diffInSeconds(now()->copy()->endOfDay()) + 60;

        return max(30, min((int) config('pagecache.ttl', 21600), $untilMidnight));
    }

    /** Eski (süresi dolmuş) kopyanın diskte tutulma süresi; yalnızca hata anında sunulur. */
    public static function staleTtl(): int
    {
        return max(self::ttl(), (int) config('pagecache.stale_ttl', 604800));
    }

    public static function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, fn () => (string) microtime(true));
    }

    /** İçerik / ayar değişti: bütün saklı sayfalar bir sonraki istekte yeniden üretilir. Panelden (web isteği) çağrılırsa, yanıt gönderildikten sonra en önemli sayfalar ısıtılır. */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (string) microtime(true));
        self::scheduleWarm();
    }

    protected static bool $warmScheduled = false;

    protected static function scheduleWarm(): void
    {
        if (self::$warmScheduled || self::$refreshing || ! self::enabled() || app()->runningInConsole() || request()->isMethodSafe()) {
            return;
        }
        self::$warmScheduled = true;
        $base = request()->getSchemeAndHttpHost();
        app()->terminating(fn () => self::warm($base));
    }

    /** Ana sayfalar + menülerdeki sayfalar: iç isteklerle (web sunucusuna gitmeden) yeniden üretilip saklanır. */
    public static function warm(string $base, int $limit = 60): void
    {
        $lock = Cache::lock('pagecache-warm', 180);
        if (! $lock->get()) {
            return;
        }
        try {
            $paths = collect(['/'])
                ->merge(\App\Models\Menu::query()->where('location', '!=', 'mega')->whereNotNull('url')->orderBy('location')->orderBy('position')->pluck('url'))
                ->map(fn ($url) => '/'.ltrim((string) parse_url((string) $url, PHP_URL_PATH), '/'))
                ->filter(fn ($path) => ! str_starts_with((string) $path, '//') && ! str_starts_with((string) $path, '/admin') && ! str_contains((string) $path, '#'))
                ->unique()->take($limit);
            foreach ($paths as $path) {
                try {
                    self::$refreshing = true;
                    app('auth')->forgetGuards(); // panelden gelen yöneticinin oturumu iç isteğe sızmasın: ziyaretçi gibi üretilir
                    app(\Illuminate\Contracts\Http\Kernel::class)->handle(Request::create($base.$path, 'GET', [], [], [], ['HTTP_USER_AGENT' => 'REIS-isitma', 'HTTP_ACCEPT' => 'text/html']));
                } catch (\Throwable $e) {
                    report($e);
                } finally {
                    self::$refreshing = false;
                }
            }
        } finally {
            $lock->release();
        }
    }

    /** İsteğin anahtarı; önbelleğe uygun değilse null. */
    public static function key(Request $request): ?string
    {
        $allowed = (array) config('pagecache.allowed_query', []);
        // Reklam / izleme parametreleri çıktıyı değiştirmez: anahtara girmez (aynı sayfa, aynı kopya).
        $query = array_diff_key($request->query(), array_flip((array) config('pagecache.ignored_query', [])));
        if (array_diff(array_keys($query), $allowed) !== []) {
            return null;
        }
        ksort($query);

        return 'pagecache:'.sha1($request->getSchemeAndHttpHost().'|'.$request->getPathInfo().'|'.http_build_query($query));
    }

    /** Bu istek ziyaretçi önbelleğine girebilir mi? (giriş yapmış yönetici, form dönüşü, parametreli / AJAX istekler dışarıda) */
    public static function eligible(Request $request): bool
    {
        if (! self::enabled() || ! $request->isMethod('GET') || $request->ajax() || $request->expectsJson() || self::key($request) === null) {
            return false;
        }
        if (auth()->check() || $request->headers->has('Authorization')) {
            return false;
        }
        $session = $request->hasSession() ? $request->session() : null;

        return ! $session || (! $session->has('errors') && ! $session->hasOldInput() && ($session->get('_flash.old', []) === []) && ($session->get('_flash.new', []) === []));
    }

    /**
     * Süresi dolmuş / içeriği değişmiş kopya ziyaretçiye hemen verildikten SONRA (yanıt gönderilince) sayfa bir iç istekle yeniden üretilip
     * saklanır; ziyaretçi hiç beklemez. Aynı sayfa için aynı anda tek yenileme (kilit). Hata olursa eski kopya durur.
     */
    public static function refresh(Request $request): void
    {
        $key = self::key($request);
        $lock = $key ? Cache::lock('pagecache-refresh:'.$key, 60) : null;
        if (! $lock || ! $lock->get()) {
            return;
        }
        try {
            self::$refreshing = true;
            app('auth')->forgetGuards();
            $sub = Request::create($request->fullUrl(), 'GET', [], [], [], [
                'HTTP_USER_AGENT' => 'REIS-yenileme',
                'HTTP_ACCEPT' => 'text/html',
                'HTTPS' => $request->isSecure() ? 'on' : 'off',
            ]);
            app(\Illuminate\Contracts\Http\Kernel::class)->handle($sub);
        } catch (\Throwable $e) {
            report($e);
        } finally {
            self::$refreshing = false;
            $lock->release();
        }
    }

    public static function strip(string $html): string
    {
        $token = csrf_token();

        return $token !== '' ? str_replace($token, self::TOKEN, $html) : $html;
    }

    public static function inject(string $html): string
    {
        return str_replace(self::TOKEN, (string) csrf_token(), $html);
    }
}
