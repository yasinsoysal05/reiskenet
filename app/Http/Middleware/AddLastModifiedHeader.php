<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddLastModifiedHeader
{
    /**
     * Yapay zeka motorları ve arama motorlarına içerik güncelliğini bildirmek için
     * Last-Modified header ekler (RFC 7231).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('admin/*') || $request->is('setlocaleApp*')) {
            return $response;
        }

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        if (!app()->bound('lastModified')) {
            return $response;
        }

        $lastModified = app('lastModified');
        if (!$lastModified instanceof \DateTimeInterface) {
            return $response;
        }

        $timestamp = $lastModified instanceof \Carbon\Carbon
            ? $lastModified->timestamp
            : $lastModified->getTimestamp();
        $httpDate = gmdate('D, d M Y H:i:s \G\M\T', $timestamp);

        $response->headers->set('Last-Modified', $httpDate);

        return $response;
    }
}
