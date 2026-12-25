<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

/**
 * Dil seçimi.
 *
 * - Panel (/admin): arayüz her zaman Türkçe; düzenlenen içeriğin dili Locales::admin().
 * - Ön yüz: dil yalnızca adresten belirlenir (/en/... → İngilizce, diğerleri → Türkçe);
 *   oturuma bağlı değildir, böylece her adres her zaman aynı dilde açılır.
 *   AJAX form gönderimleri sayfanın dilini "locale" alanıyla taşır (yanıt mesajları o dilde döner).
 */
class Localization
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('admin') || $request->is('admin/*') || $request->is('laravel-filemanager*')) {
            App::setLocale('tr');
            Carbon::setLocale('tr');

            return $next($request);
        }

        $locale = Locales::fromSegment($request->segment(1));
        if (! $request->isMethod('GET') && Locales::exists($request->input('locale'))) {
            $locale = (string) $request->input('locale');
        }

        // Ön yüz formları (/form/...) adresinde dil taşımaz: gönderildikleri sayfanın adresinden bulunur ("sayfa" alanı).
        if ($request->is('form/*') && ! $request->filled('locale')) {
            $page = is_string($request->input('sayfa')) ? $request->input('sayfa') : (string) $request->headers->get('referer');
            $locale = Locales::fromSegment(explode('/', trim((string) parse_url($page, PHP_URL_PATH), '/'))[0]);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);
        // Oturumdaki appLocale, dil bağımlı yardımcılar için tutulur.
        Session::put('appLocale', $locale);

        return $next($request);
    }
}
