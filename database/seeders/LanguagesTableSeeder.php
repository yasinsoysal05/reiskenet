<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguagesTableSeeder extends Seeder
{
    /**
     * Başlangıç dilleri: Türkçe (temel dil, adreslerde önek yok), İngilizce (/en) ve Almanca (/ger: tasarım verisindeki önek; ReisSeeder sonunda /de olur).
     * Yeni dil panelden (Ayarlar › Diller) eklenir; bu seeder yalnızca eksik olanları kurar, panelde yapılan değişikliği ezmez.
     */
    public function run(): void
    {
        $rows = [
            ['language_code' => 'tr', 'prefix' => 'tr', 'locale' => 'tr_TR', 'base' => 1, 'title' => 'Türkçe', 'flag' => 'tr', 'order' => 1],
            ['language_code' => 'en', 'prefix' => 'en', 'locale' => 'en_US', 'base' => 0, 'title' => 'English', 'flag' => 'en', 'order' => 2],
            ['language_code' => 'de', 'prefix' => 'ger', 'locale' => 'de_DE', 'base' => 0, 'title' => 'Deutsch', 'flag' => 'de', 'order' => 3],
        ];
        foreach ($rows as $row) {
            if (! DB::table('languages')->where('language_code', $row['language_code'])->exists()) {
                DB::table('languages')->insert($row + ['is_active' => 1, 'image' => null, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
