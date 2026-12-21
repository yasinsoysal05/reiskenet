<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('admin') || $request->is('admin/*') || $request->is('laravel-filemanager*')) {
            return $response;
        }

        if (! $response->headers->has('X-Content-Type-Options')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        }

        if (! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        }

        $response->headers->set('Referrer-Policy', config('security-headers.referrer_policy', 'strict-origin-when-cross-origin'), false);

        $permissionsPolicy = config('security-headers.permissions_policy');
        if (is_string($permissionsPolicy) && $permissionsPolicy !== '') {
            $response->headers->set('Permissions-Policy', $permissionsPolicy, false);
        }

        $csp = config('security-headers.content_security_policy');
        if (is_string($csp) && $csp !== '' && ! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $csp, false);
        }

        if ($request->secure()) {
            $hsts = config('security-headers.hsts');
            if (is_string($hsts) && $hsts !== '' && ! $response->headers->has('Strict-Transport-Security')) {
                $response->headers->set('Strict-Transport-Security', $hsts, false);
            }
        }

        return $response;
    }
}
