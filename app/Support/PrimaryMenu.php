<?php

namespace App\Support;

use App\Models\Language;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Pageslug;
use Illuminate\Support\Facades\DB;

/**
 * Ana menüye tasarımda olmayan öğeleri ekler: başa "Ana Sayfa", "Galeri"nin altına resim ve video galerisi.
 * Panelden zaten eklenmişse dokunmaz; menüsü olmayan dile bir şey eklemez.
 *
 * Seed'de ve 2026_12_29_100000 migration'ında çalışır (kapalı dillerin menüleri de güncellenir, bu yüzden Locales kullanılmaz).
 */
class PrimaryMenu
{
    private const TITLES = [
        'tr' => ['Ana Sayfa', 'Resim Galerisi', 'Video Galerisi'],
        'en' => ['Home', 'Image Gallery', 'Video Gallery'],
        'de' => ['Startseite', 'Bildergalerie', 'Videogalerie'],
    ];

    /** Resim galerisi sayfasının adresi => video galerisi sayfasının adresi. */
    private const GALLERIES = ['resim-galerisi' => 'video-galerisi', 'image-gallery' => 'video-gallery'];

    public static function run(): void
    {
        DB::transaction(function () {
            foreach (Language::query()->get() as $language) {
                $rows = Menu::query()->where('language_code', $language->language_code)->where('location', 'primary')
                    ->orderBy('position')->orderBy('id')->get();
                if ($rows->isNotEmpty()) {
                    self::addHome($language, $rows);
                    self::addGalleries($language, $rows);
                }
            }
        });
        SiteNavigation::flush();
    }

    private static function addHome(Language $language, $rows): void
    {
        $home = $language->base ? '/' : '/'.trim((string) ($language->prefix ?: $language->language_code), '/');
        // Yalnızca blogu olan dilin (fr, ru, hr) ana sayfası yoktur.
        if (! Page::query()->where('language_code', $language->language_code)->where('type', 'home')->exists()) {
            return;
        }
        if ($rows->contains(fn (Menu $row) => $row->url !== '#' && ! str_starts_with((string) $row->url, '/#') && SiteNavigation::samePath((string) $row->url, $home))) {
            return;
        }
        Menu::query()->where('language_code', $language->language_code)->where('location', 'primary')->where('parent_id', 0)->increment('position');
        self::add($language, self::titles($language)[0], $home, 0, 1);
    }

    private static function addGalleries(Language $language, $rows): void
    {
        foreach ($rows->where('parent_id', 0) as $row) {
            $path = trim((string) $row->url, '/');
            $video = self::GALLERIES[basename($path)] ?? null;
            if ($video === null || $rows->contains('parent_id', $row->id)
                || ! Pageslug::query()->where('lang', $language->language_code)->where('url', $video)->exists()) {
                continue;
            }
            $folder = str_contains($path, '/') ? '/'.dirname($path).'/' : '/';
            [, $imageTitle, $videoTitle] = self::titles($language);
            self::add($language, $imageTitle, '/'.$path, $row->id, 1);
            self::add($language, $videoTitle, $folder.$video, $row->id, 2);
        }
    }

    /** @return array{string, string, string} */
    private static function titles(Language $language): array
    {
        return self::TITLES[$language->language_code] ?? self::TITLES['en'];
    }

    private static function add(Language $language, string $title, string $url, int $parentId, int $position): void
    {
        (new Menu)->forceFill([
            'language_code' => $language->language_code, 'location' => 'primary', 'title' => $title, 'type' => 'link', 'url' => $url,
            'position' => $position, 'parent_id' => $parentId, 'route_id' => 0, 'user_id' => (int) DB::table('users')->min('id'),
        ])->save();
    }
}
