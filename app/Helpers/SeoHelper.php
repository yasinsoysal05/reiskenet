<?php

namespace App\Helpers;

use App\Models\Setting;

class SeoHelper
{
    /**
     * Open Graph locale codes (BCP 47).
     */
    public static function ogLocale(string $languageCode): string
    {
        return match ($languageCode) {
            'en' => 'en_US',
            'tr' => 'tr_TR',
            'ru' => 'ru_RU',
            default => str_replace('_', '-', $languageCode),
        };
    }

    /**
     * @return array<string, string> e.g. ['en_US' => 'https://…']
     */
    public static function ogLocaleAlternates(array $hreflangAlternates, string $currentLocale): array
    {
        $map = [];
        foreach ($hreflangAlternates as $lang => $url) {
            if ($lang === 'x-default' || ! is_string($url) || $url === '') {
                continue;
            }
            if ($lang === $currentLocale) {
                continue;
            }
            $map[self::ogLocale($lang)] = $url;
        }

        return $map;
    }

    /**
     * @param  array<string, string|null>|null  $socialMedias
     * @return list<string>
     */
    public static function organizationSameAs(?array $socialMedias): array
    {
        if (! is_array($socialMedias)) {
            return [];
        }

        return array_values(array_filter(array_map(static function ($url) {
            if (! is_string($url) || trim($url) === '') {
                return null;
            }
            $url = trim($url);
            if (! preg_match('#^https?://#i', $url)) {
                return 'https://'.ltrim($url, '/');
            }

            return $url;
        }, $socialMedias)));
    }

    public static function isSitemapEnabled(): bool
    {
        $row = Setting::where('option_name', 'sitemap')->first();

        return $row && $row->option_value === 'true';
    }

    public static function isIndexingEnabled(): bool
    {
        if (config('app.noindex')) {
            return false;
        }
        $row = Setting::where('option_name', 'site_indexing')->first();

        return ! $row || $row->option_value !== 'false';
    }

    public static function sitemapLocForItem(object $item, string $baseLangCode): string
    {
        // Ana sayfa kendi slug'ı (/anasayfa) yerine kök adresle listelenir; /anasayfa 301 ile köke gider.
        if (($item->type ?? null) === 'home') {
            return url('/');
        }

        $path = '';
        if (method_exists($item, 'link')) {
            $path = ltrim((string) $item->link(), '/');
        } elseif (! empty($item->url ?? null)) {
            $path = ltrim((string) $item->url, '/');
        }

        if ($path === '' || $path === 'ana-sayfa') {
            return url('/');
        }

        return url('/'.$path);
    }
}
