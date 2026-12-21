<?php

$publicPath = __DIR__.'/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

function minifyCss(string $css): string
{
    $css = preg_replace('!/\*[^*]*\*+([^/*][^*]*\*+)*/!', '', $css);
    $css = preg_replace('/\s+/', ' ', $css);
    $css = preg_replace('/\s*([{};:,>])\s*/', '$1', $css);
    $css = preg_replace('/\(\s+/', '(', $css);
    $css = preg_replace('/\s+\)/', ')', $css);
    $css = preg_replace('/;}/', '}', $css);
    return trim($css);
}

// Serve cacheable static assets with long-lived headers (artisan serve / php -S).
if ($uri !== '/' && $uri !== '' && file_exists($publicPath.$uri)) {
    $path = $publicPath.$uri;

    if (is_file($path)) {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // Let the PHP server handle PHP files normally.
        if ($extension === 'php') {
            return false;
        }

        $cacheableExtensions = [
            'css', 'js', 'mjs',
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'avif',
            'woff', 'woff2', 'ttf', 'otf', 'eot',
        ];

        $mimeTypes = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'mjs' => 'application/javascript; charset=UTF-8',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'avif' => 'image/avif',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
            'eot' => 'application/vnd.ms-fontobject',
        ];

        if (in_array($extension, $cacheableExtensions, true)) {
            $maxAge = 31536000; // 1 year
            header('Cache-Control: public, max-age='.$maxAge.', immutable');
            header('Expires: '.gmdate('D, d M Y H:i:s', time() + $maxAge).' GMT');
        } else {
            // Defer to the built-in server for non-cacheable static files.
            return false;
        }

        $contentType = $mimeTypes[$extension] ?? null;
        if (! $contentType && function_exists('mime_content_type')) {
            $contentType = mime_content_type($path);
        }
        if ($contentType) {
            header('Content-Type: '.$contentType);
        }

        $compressibleExtensions = [
            'css', 'js', 'mjs', 'svg', 'html', 'json', 'txt',
        ];
        $acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
        $shouldGzip = in_array($extension, $compressibleExtensions, true)
            && stripos($acceptEncoding, 'gzip') !== false;
        $shouldMinifyCss = $extension === 'css';

        $needsBuffer = $shouldGzip || $shouldMinifyCss;
        if ($needsBuffer) {
            $content = file_get_contents($path);
            if ($content !== false) {
                if ($shouldMinifyCss) {
                    $content = minifyCss($content);
                }
                if ($shouldGzip) {
                    $gzipped = gzencode($content, 6);
                    if ($gzipped !== false) {
                        header('Content-Encoding: gzip');
                        header('Vary: Accept-Encoding');
                        header('Content-Length: '.strlen($gzipped));
                        echo $gzipped;
                        return true;
                    }
                } else {
                    header('Content-Length: '.strlen($content));
                    echo $content;
                    return true;
                }
            }
        }

        $size = filesize($path);
        if ($size !== false) {
            header('Content-Length: '.$size);
        }

        readfile($path);

        return true;
    }
}

require_once $publicPath.'/index.php';
