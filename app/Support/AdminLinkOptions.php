<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;

/**
 * Blok editöründeki "link" alanları ve menü editörü için site içi bağlantı önerileri (içerik dilinde).
 */
class AdminLinkOptions
{
    /** @return list<array{group: string, label: string, url: string}> */
    public static function all(?string $language = null): array
    {
        $lang = Locales::exists($language) ? $language : Locales::admin();
        $out = [['group' => 'Bölüm', 'label' => 'Ana sayfa', 'url' => Locales::home($lang)], ['group' => 'Bölüm', 'label' => 'Bilgi formu (bu sayfada)', 'url' => '#iletisim']];

        $add = function (string $group, $items) use (&$out) {
            foreach ($items as $item) {
                try {
                    $out[] = ['group' => $group, 'label' => (string) $item->title, 'url' => '/'.ltrim((string) $item->link(), '/')];
                } catch (\Throwable) {
                    // Adresi çıkarılamayan içerik önerilerde gösterilmez.
                }
            }
        };

        $add('Sayfa', Page::query()->where('language_code', $lang)->where('type', '<>', 'home')->with(['pageslug', 'parent.pageslug'])->orderBy('title')->get());
        $add('Ürün kategorisi', ProductCategory::query()->where('language_code', $lang)->orderBy('order')->get());
        $add('Ürün', Product::query()->where('language_code', $lang)->with('category')->orderBy('order')->get());
        $add('Blog yazısı', Post::query()->where('type', PostKind::NEWS)->where('language_code', $lang)->with('postslug')->latest()->limit(60)->get());

        return $out;
    }
}
