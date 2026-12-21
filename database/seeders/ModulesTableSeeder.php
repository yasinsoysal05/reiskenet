<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModulesTableSeeder extends Seeder
{
    /**
     * Admin modül listesi (sitemap ve çöp kutusu da bunu kullanır).
     * route_available = '1' olanlar sitemap'e girer.
     */
    public function run(): void
    {
        $now = Carbon::now();
        $rows = [
            ['title' => 'Sayfalar', 'icon' => 'bx bx-file', 'type' => 'page', 'route_available' => '1', 'trash' => 1],
            ['title' => 'Ürünler', 'icon' => 'bx bx-package', 'type' => 'product', 'route_available' => '1', 'trash' => 1],
            ['title' => 'Ürün kategorileri', 'icon' => 'bx bx-category', 'type' => 'product_category', 'route_available' => '1', 'trash' => 1],
            ['title' => 'Blog', 'icon' => 'bx bx-news', 'type' => 'post', 'route_available' => '1', 'trash' => 1],
            ['title' => 'Medya', 'icon' => 'bx bx-image', 'type' => 'media', 'route_available' => '0', 'trash' => 0],
            ['title' => 'Menü', 'icon' => 'bx bx-menu', 'type' => 'menu', 'route_available' => '0', 'trash' => 0],
            ['title' => 'Formlar', 'icon' => 'bx bx-envelope', 'type' => 'contact', 'route_available' => '0', 'trash' => 0],
            ['title' => 'Bülten', 'icon' => 'bx bx-mail-send', 'type' => 'subscribe', 'route_available' => '0', 'trash' => 0],
            ['title' => 'Kullanıcılar', 'icon' => 'bx bx-user', 'type' => 'user', 'route_available' => '0', 'trash' => 0],
            ['title' => 'Ayarlar', 'icon' => 'bx bx-cog', 'type' => 'setting', 'route_available' => '0', 'trash' => 0],
            ['title' => 'Çöp kutusu', 'icon' => 'bx bx-trash', 'type' => 'trash_recovery', 'route_available' => '0', 'trash' => 0],
        ];

        DB::table('modules')->delete(); // truncate MySQL'de işlemi bitirir (testlerde veri sızar)
        DB::table('modules')->insert(array_map(static fn (array $row): array => $row + [
            'status' => 'active',
            'tag_status' => 'passive',
            'tab_status' => 'passive',
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows));
    }
}
