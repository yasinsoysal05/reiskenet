<?php

namespace Database\Seeders;

use App\Models\Path;
use Illuminate\Database\Seeder;

/**
 * Adres önekleri (dil başına). Panelden Ayarlar › Kalıcı Bağlantılar ile değiştirilir.
 *
 *  - Blog listesi ve yazıları: /blog, /blog/{yazı} (liste sayfası ile yazının öneki aynı olmalı)
 *  - Ürün kategorisi: /urunler/{kategori} (EN/DE canlı sitedeki gibi kökte: /en/{kategori})
 *  - Ürün: /urunler/{kategori}/{ürün} ("{category}" yer tutucusu kategorinin adresiyle değişir); EN/DE: /en/product/{ürün}
 */
class PathsTableSeeder extends Seeder
{
    public const DEFINITIONS = [
        // path_type_id, type, [dil => etiket]
        [1, 'page', ['tr' => 'sayfa', 'en' => 'page', 'de' => 'seite']],
        [2, 'post_list', ['tr' => 'blog', 'en' => 'blog', 'de' => 'blog']],
        [8, 'post', ['tr' => 'blog', 'en' => 'blog', 'de' => 'blog']],
        [13, 'category', ['tr' => 'kategori', 'en' => 'category', 'de' => 'kategorie']],
        [15, 'post_category', ['tr' => 'blog', 'en' => 'blog', 'de' => 'blog']],
        [20, 'product_category', ['tr' => 'urunler', 'en' => '', 'de' => '']],
        [21, 'product', ['tr' => 'urunler/{category}', 'en' => 'product', 'de' => 'product']],
    ];

    public function run(): void
    {
        foreach (self::DEFINITIONS as [$pathTypeId, $type, $labels]) {
            foreach ($labels as $language => $label) {
                Path::query()->firstOrCreate(
                    ['type' => $type, 'language_code' => $language],
                    ['path_type_id' => $pathTypeId, 'label' => $label]
                );
            }
        }
        Path::flushMemo();
    }
}
