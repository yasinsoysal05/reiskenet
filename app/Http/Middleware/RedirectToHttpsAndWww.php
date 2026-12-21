<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectToHttpsAndWww
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $https = $request->secure();

        // Redirect HTTP to HTTPS
        if (!$https) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        // Canonical host: apex (non-www)
        if (str_starts_with($host, 'www.')) {
            $apex = substr($host, 4);

            return redirect()->to(
                $request->getScheme().'://'.$apex.$request->getRequestUri(),
                301
            );
        }

        return $next($request);
    }
}
