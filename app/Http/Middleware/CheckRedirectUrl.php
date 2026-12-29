<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Ayarlar › Yönlendirmeler tablosundaki kayıtları 301 ile uygular
 * (ör. eski sitenin /hakkimizda/ adresleri → yeni adresler). `/klasor/*` kaydı klasörün tüm alt adreslerini yönlendirir; hedef de `/*` ile biterse
 * alt yol korunur (önek değişikliği: `/eski-blog/*` → `/blog/*`).
 */
class CheckRedirectUrl
{
    public const CACHE_KEY = 'redirects:map';

    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = self::normalize($request->getPathInfo());
        if ($path === '/' || preg_match('#^/(admin|storage|livewire|laravel-filemanager|assets|site|vendor|js|css)(/|$)#', $path)) {
            return $next($request);
        }

        $target = self::target($path, self::map());
        if ($target !== null) {
            $query = $request->getQueryString();

            return redirect()->to($target.($query && ! str_contains($target, '?') ? '?'.$query : ''), 301);
        }

        return $next($request);
    }

    /**
     * Adresin son hedefi; yönlendirme yoksa null. Art arda gelen kayıtlar (/ger/a → /de/a → /de/b) tek 301'de birleşir.
     *
     * @param  array<string, string>  $map
     */
    private static function target(string $path, array $map): ?string
    {
        $target = null;
        $seen = [$path];
        while (($next = self::lookup(end($seen), $map)) !== null) {
            $key = self::normalize($next);
            if ($key === $path) {
                return null; // kendine dönen kayıt: sayfa açılsın
            }
            if (in_array($key, $seen, true)) {
                break;
            }
            $target = $next;
            $seen[] = $key;
            if (! preg_match('~^/(?!/)[^?#]*$~', $next)) {
                break; // dış adres ya da sorgu / bölüm içeren hedef: olduğu gibi
            }
        }

        return $target;
    }

    /** @param  array<string, string>  $map */
    private static function lookup(string $path, array $map): ?string
    {
        if ($path === '/' || isset($map[$path])) {
            return $path === '/' ? null : $map[$path];
        }
        // "/eski/klasor/*" kayıtları: o klasörün altındaki tüm adresler; en dar klasör geçerlidir. Hedef de "/*" ile bitiyorsa kalan yol
        // hedefe aynen eklenir ("/eski-blog/*" → "/blog/*": /eski-blog/x → /blog/x; /eski-blog → /blog).
        $match = null;
        foreach ($map as $from => $to) {
            if (str_ends_with($from, '/*') && str_starts_with($path.'/', substr($from, 0, -1)) && strlen($from) > strlen((string) $match)) {
                $match = $from;
            }
        }
        if ($match === null) {
            return null;
        }
        $to = $map[$match];
        $rest = implode('/', array_map('rawurlencode', explode('/', substr($path, strlen($match) - 2))));

        return str_ends_with($to, '/*') ? substr($to, 0, -2).$rest : $to;
    }

    /** "/eski-adres/" ve "https://site/eski-adres" aynı anahtara iner: "/eski-adres". */
    public static function normalize(?string $url): string
    {
        $url = trim((string) $url);
        if (preg_match('#^https?://[^/]+(.*)$#i', $url, $m)) {
            $url = $m[1];
        }
        $url = rawurldecode(strtok($url, '?#') ?: '');
        $url = '/'.trim($url, '/');

        return mb_strtolower($url, 'UTF-8');
    }

    /** @return array<string, string> */
    public static function map(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(30), function () {
            if (! Schema::hasTable('redirects')) {
                return [];
            }

            return Redirect::query()->get(['url', 'redirect_url'])
                ->mapWithKeys(fn ($r) => [self::normalize($r->url) => (string) $r->redirect_url])
                ->all();
        });
    }
}
