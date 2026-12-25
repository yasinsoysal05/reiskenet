<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Sitenin tek adresi APP_URL'dir: www'li hâli (APP_URL www'liyse www'suz hâli) aynı sayfaya 301 ile gider. Başka alan adlarına
 * (yerel geliştirme, sunucunun IP'si) dokunulmaz. http → https yönlendirmesini web sunucusu yapar.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next)
    {
        $base = rtrim((string) config('app.url'), '/');
        $canonical = strtolower((string) parse_url($base, PHP_URL_HOST));
        $host = strtolower($request->getHost());

        if ($host !== $canonical && preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', $canonical) && $request->isMethodSafe()) {
            return redirect()->away($base.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
