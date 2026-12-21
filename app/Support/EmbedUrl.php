<?php

namespace App\Support;

/**
 * "Gömülü İçerik" bölümünün adres doğrulaması: yalnızca config/embeds.php'deki alan adları, yalnızca https.
 * Panele <iframe …> kodu da yapıştırılabilir; src adresi ayıklanır.
 */
class EmbedUrl
{
    /** @return string|null gömülebilir adres; izin verilmeyen ya da geçersizse null */
    public static function normalize(?string $input): ?string
    {
        $url = trim((string) $input);
        if ($url === '') {
            return null;
        }
        if (preg_match('/src=["\']([^"\']+)["\']/i', $url, $m)) {
            $url = $m[1];
        }
        $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $host = strtolower($parts['host']);
        if (! array_key_exists($host, (array) config('embeds.hosts'))) {
            return null;
        }
        // Google'da yalnızca harita gömmesi (www.google.com başka sayfaları da barındırır).
        if ($host === 'www.google.com') {
            $path = $parts['path'] ?? '';
            $classic = $path === '/maps' && str_contains($parts['query'] ?? '', 'output=embed'); // maps?q=…&output=embed
            if (! str_starts_with($path, '/maps/embed') && ! $classic) {
                return null;
            }
        }
        // youtube.com/watch gömülemez; /embed/ biçimi gerekir (video bağlantıları "Video" bölümüyle eklenir).
        if (in_array($host, ['www.youtube.com'], true) && ! str_starts_with($parts['path'] ?? '', '/embed/')) {
            return null;
        }

        return $url;
    }

    /** CSP frame-src için https://alanadi listesi. */
    public static function cspHosts(): string
    {
        return implode(' ', array_map(fn (string $host) => 'https://'.$host, array_keys((array) config('embeds.hosts'))));
    }
}
