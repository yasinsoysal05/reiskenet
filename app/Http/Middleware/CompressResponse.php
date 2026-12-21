<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompressResponse
{
    private const COMPRESSIBLE_TYPES = [
        'text/',
        'application/json',
        'application/javascript',
        'application/x-javascript',
        'application/xml',
        'application/xhtml+xml',
        'image/svg+xml',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return $response;
        }

        $compressed = gzencode($content, 6);
        if ($compressed === false) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $this->appendVaryHeader($response, 'Accept-Encoding');

        return $response;
    }

    private function shouldCompress(Request $request, Response $response): bool
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if ($response->headers->has('Content-Encoding')) {
            return false;
        }

        $acceptEncoding = $request->headers->get('Accept-Encoding', '');
        if (stripos($acceptEncoding, 'gzip') === false) {
            return false;
        }

        $contentType = $response->headers->get('Content-Type', '');
        if (! $this->isCompressibleContentType($contentType)) {
            return false;
        }

        return true;
    }

    private function isCompressibleContentType(string $contentType): bool
    {
        $contentType = strtolower($contentType);
        foreach (self::COMPRESSIBLE_TYPES as $type) {
            if (str_starts_with($contentType, $type)) {
                return true;
            }
        }
        return false;
    }

    private function appendVaryHeader(Response $response, string $value): void
    {
        $existing = $response->headers->get('Vary');
        if (! $existing) {
            $response->headers->set('Vary', $value);
            return;
        }

        $values = array_map('trim', explode(',', $existing));
        if (! in_array($value, $values, true)) {
            $values[] = $value;
            $response->headers->set('Vary', implode(', ', $values));
        }
    }
}
