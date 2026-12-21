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

        $map = self::map();
        $target = $map[$path] ?? null;
        if ($target === null) {
            // "/eski/klasor/*" kayıtları: o klasörün altındaki tüm adresler. Hedef de "/*" ile bitiyorsa kalan yol hedefe aynen eklenir
            // ("/eski-blog/*" → "/blog/*": /eski-blog/x → /blog/x; /eski-blog → /blog).
            foreach ($map as $from => $to) {
                if (str_ends_with($from, '/*') && str_starts_with($path.'/', substr($from, 0, -1))) {
                    $target = str_ends_with($to, '/*') ? substr($to, 0, -2).substr($path, strlen($from) - 2) : $to;
                    break;
                }
            }
        }
        if ($target !== null && self::normalize($target) !== $path) {
            $query = $request->getQueryString();

            return redirect()->to($target.($query && ! str_contains($target, '?') ? '?'.$query : ''), 301);
        }

        return $next($request);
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
