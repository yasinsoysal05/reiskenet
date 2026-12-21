<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ziyaretçi sayfa önbelleği: oturum açmamış ziyaretçinin 200 dönen HTML sayfası (CSRF belirteci yer tutucuyla) saklanır;
 * sonraki istekler veritabanına ve şablonlara dokunmadan sunulur. `X-Page-Cache: HIT | MISS | STALE` başlığı durumu gösterir (STALE = süresi dolmuş kopya hemen verildi, sayfa yanıttan sonra yenileniyor; ya da 5xx hatasında eski kopya).
 * Kurallar ve geçersiz kılma: App\Support\PageCache, config/pagecache.php.
 */
class CacheGuestPages
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PageCache::eligible($request)) {
            return $next($request);
        }

        $key = PageCache::key($request);
        $entry = PageCache::$refreshing ? null : Cache::get($key);
        $hasCopy = is_array($entry) && isset($entry['html']);
        $sameContent = $hasCopy && ($entry['v'] ?? null) === PageCache::version();

        if ($sameContent && ($entry['exp'] ?? 0) > now()->timestamp) {
            return response(PageCache::inject($entry['html']), 200, ['Content-Type' => $entry['type'], 'X-Page-Cache' => 'HIT']);
        }

        // Yalnızca SÜRESİ dolmuş (içerik değişmemiş) kopya: ziyaretçi beklemez, kopya hemen verilir, sayfa yanıttan sonra yenilenir.
        // İçerik değişmişse (sürüm yenilendi) eski kopya sunulmaz: güncel sayfa üretilir (kopya yalnızca hata anı için saklı kalır).
        if ($sameContent) {
            app()->terminating(fn () => PageCache::refresh($request));

            return response(PageCache::inject($entry['html']), 200, ['Content-Type' => $entry['type'], 'X-Page-Cache' => 'STALE']);
        }

        $response = $next($request);

        // Veritabanı / uygulama hatası (5xx): elimizdeki kopya (eski de olsa) sunulur, ziyaretçi 500 görmez (ör. MySQL kapandığında).
        if ($response->getStatusCode() >= 500 && $hasCopy) {
            return response(PageCache::inject($entry['html']), 200, ['Content-Type' => $entry['type'], 'X-Page-Cache' => 'STALE']);
        }

        // `X-Page-Cache: BYPASS` işaretli yanıt (bağımsız HTML sayfa: kendi güvenlik başlığı vardır) önbelleğe alınmaz.
        if ($response->getStatusCode() === 200 && ! $response->headers->has('Location') && $response->headers->get('X-Page-Cache') !== 'BYPASS' && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            Cache::put($key, [
                'v' => PageCache::version(),
                'exp' => now()->timestamp + PageCache::ttl(),
                'html' => PageCache::strip((string) $response->getContent()),
                'type' => $response->headers->get('Content-Type'),
            ], PageCache::staleTtl());
            $response->headers->set('X-Page-Cache', 'MISS');
        } elseif (PageCache::$refreshing && $response->getStatusCode() < 500) {
            Cache::forget($key); // sayfa artık yok / yönleniyor (silindi, taslağa alındı): eski kopya sunulmaya devam etmesin
        }

        return $response;
    }
}
