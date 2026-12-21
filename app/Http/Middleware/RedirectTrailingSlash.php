<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RedirectTrailingSlash
{
  /**
   * @param Request $request
   * @param Closure $next
   * @return mixed|void
   */
  public function handle(Request $request, Closure $next)
  {
    $pathInfo = $request->getPathInfo();
    if ($request->isMethod('get') && Str::endsWith($pathInfo, '/') && $pathInfo != '/') {
      $queryString = count($request->all()) ? '?' . http_build_query($request->all()) : '';
      return response('', 301)->header('Location', rtrim($pathInfo, '/') . $queryString);
    }

    return $next($request);
  }
}
