<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SeoRobotsPolicy
{
    /** @var list<string> */
    protected array $noindexPrefixes = [
        'account',
        'admin',
        'register',
        'forgot-password',
        'reset-password',
        'laravel-filemanager',
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($this->shouldNoindex($request)) {
            View::share('seoRobots', 'noindex, nofollow');
        }

        $response = $next($request);

        // Test sunucusu (APP_NOINDEX=true): görseller, PDF'ler ve site haritası dahil her yanıt indekslenmez.
        if (config('app.noindex')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    protected function shouldNoindex(Request $request): bool
    {
        if ($request->query->has('s')) {
            return true;
        }

        $path = trim($request->path(), '/');
        if ($path === '') {
            return false;
        }

        $first = explode('/', $path)[0];

        if (in_array($first, $this->noindexPrefixes, true)) {
            return true;
        }

        return in_array($path, [
            'password-reset',
            'password-reset-code',
            'account-activate',
            'en/account-activate',
            'account/settings',
            'en/register',
        ], true);
    }
}
