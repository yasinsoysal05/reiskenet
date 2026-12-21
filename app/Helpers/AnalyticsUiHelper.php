<?php

namespace App\Helpers;

class AnalyticsUiHelper
{
    public static function referrerHost(?string $referrer): string
    {
        $referrer = trim((string) $referrer);

        if ($referrer === '' || $referrer === '(direct)' || $referrer === '(not set)') {
            return __('admin.AnalyticsDirectTraffic');
        }

        if (! str_contains($referrer, '://')) {
            $referrer = 'https://' . ltrim($referrer, '/');
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        return $host ?: $referrer;
    }

    public static function referrerFaviconUrl(?string $referrer): ?string
    {
        $referrer = trim((string) $referrer);

        if ($referrer === '' || $referrer === '(direct)' || $referrer === '(not set)') {
            return null;
        }

        $host = parse_url(
            str_contains($referrer, '://') ? $referrer : 'https://' . ltrim($referrer, '/'),
            PHP_URL_HOST
        );

        if (! $host) {
            return null;
        }

        return 'https://www.google.com/s2/favicons?domain=' . urlencode($host) . '&sz=64';
    }

    /**
     * @return array{icon: string, label: string, color: string, logo: ?string}
     */
    public static function browserMeta(?string $browser): array
    {
        $key = strtolower(trim((string) $browser));

        $map = [
            'chrome' => ['icon' => 'ti-brand-chrome', 'color' => 'success', 'logo' => 'https://cdn.simpleicons.org/googlechrome/4285F4'],
            'safari' => ['icon' => 'ti-brand-safari', 'color' => 'info', 'logo' => 'https://cdn.simpleicons.org/safari/006CFF'],
            'firefox' => ['icon' => 'ti-brand-firefox', 'color' => 'warning', 'logo' => 'https://cdn.simpleicons.org/firefox/FF7139'],
            'microsoft edge' => ['icon' => 'ti-brand-edge', 'color' => 'primary', 'logo' => 'https://cdn.simpleicons.org/microsoftedge/0078D7'],
            'edge' => ['icon' => 'ti-brand-edge', 'color' => 'primary', 'logo' => 'https://cdn.simpleicons.org/microsoftedge/0078D7'],
            'opera' => ['icon' => 'ti-brand-opera', 'color' => 'danger', 'logo' => 'https://cdn.simpleicons.org/opera/FF1B2D'],
            'samsung internet' => ['icon' => 'ti-device-mobile', 'color' => 'dark', 'logo' => 'https://cdn.simpleicons.org/samsung/1428A0'],
            'android webview' => ['icon' => 'ti-brand-android', 'color' => 'success', 'logo' => 'https://cdn.simpleicons.org/android/3DDC84'],
            'internet explorer' => ['icon' => 'ti-brand-windows', 'color' => 'info', 'logo' => 'https://cdn.simpleicons.org/internetexplorer/0076D6'],
        ];

        if (isset($map[$key])) {
            return [
                'icon' => $map[$key]['icon'],
                'label' => $browser ?: __('admin.AnalyticsUnknown'),
                'color' => $map[$key]['color'],
                'logo' => $map[$key]['logo'],
            ];
        }

        foreach ($map as $needle => $meta) {
            if ($needle !== '' && str_contains($key, $needle)) {
                return [
                    'icon' => $meta['icon'],
                    'label' => $browser ?: __('admin.AnalyticsUnknown'),
                    'color' => $meta['color'],
                    'logo' => $meta['logo'],
                ];
            }
        }

        return [
            'icon' => 'ti-browser',
            'label' => $browser ?: __('admin.AnalyticsUnknown'),
            'color' => 'secondary',
            'logo' => null,
        ];
    }

    public static function pageHref(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '#';
        }

        if (str_contains($url, '://')) {
            return $url;
        }

        return 'https://' . ltrim($url, '/');
    }

    public static function pageHost(?string $url): string
    {
        $href = self::pageHref($url);

        if ($href === '#') {
            return '';
        }

        return parse_url($href, PHP_URL_HOST) ?: $href;
    }

    /**
     * @return array{icon: string, label: string, color: string, logo: ?string}
     */
    public static function osMeta(?string $os): array
    {
        $key = strtolower(trim((string) $os));

        $map = [
            'windows' => ['icon' => 'ti-brand-windows', 'color' => 'info', 'logo' => 'https://cdn.simpleicons.org/microsoft/0078D4'],
            'macintosh' => ['icon' => 'ti-brand-apple', 'color' => 'dark', 'logo' => 'https://cdn.simpleicons.org/apple/000000'],
            'mac os x' => ['icon' => 'ti-brand-apple', 'color' => 'dark', 'logo' => 'https://cdn.simpleicons.org/apple/000000'],
            'ios' => ['icon' => 'ti-brand-apple', 'color' => 'secondary', 'logo' => 'https://cdn.simpleicons.org/apple/000000'],
            'android' => ['icon' => 'ti-brand-android', 'color' => 'success', 'logo' => 'https://cdn.simpleicons.org/android/3DDC84'],
            'linux' => ['icon' => 'ti-brand-ubuntu', 'color' => 'warning', 'logo' => 'https://cdn.simpleicons.org/linux/FCC624'],
            'ubuntu' => ['icon' => 'ti-brand-ubuntu', 'color' => 'warning', 'logo' => 'https://cdn.simpleicons.org/ubuntu/E95420'],
            'chrome os' => ['icon' => 'ti-brand-chrome', 'color' => 'primary', 'logo' => 'https://cdn.simpleicons.org/googlechrome/4285F4'],
        ];

        if (isset($map[$key])) {
            return [
                'icon' => $map[$key]['icon'],
                'label' => $os ?: __('admin.AnalyticsUnknown'),
                'color' => $map[$key]['color'],
                'logo' => $map[$key]['logo'],
            ];
        }

        foreach ($map as $needle => $meta) {
            if ($needle !== '' && str_contains($key, $needle)) {
                return [
                    'icon' => $meta['icon'],
                    'label' => $os ?: __('admin.AnalyticsUnknown'),
                    'color' => $meta['color'],
                    'logo' => $meta['logo'],
                ];
            }
        }

        return [
            'icon' => 'ti-device-laptop',
            'label' => $os ?: __('admin.AnalyticsUnknown'),
            'color' => 'secondary',
            'logo' => null,
        ];
    }
}
