<?php

use App\Models\Translation;
use App\Support\DatabaseTranslationLoader;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Sayfa, ürün ve kategori içeriğindeki "HTML bölümü" blokları alanlı bölümlere çevrilir; panelde metin, görsel ve listeler
 * tek tek düzenlenir. Birebir çevrilemeyen bölüm HTML olarak kalır. Eski içerik storage/app/backups altına yazılır.
 */
return new class extends Migration
{
    /** Yeni bölüm şablonlarının ekran okuyucu metinleri. */
    private const STRINGS = [
        'Aşağı kaydır' => ['en' => 'Scroll down', 'de' => 'Nach unten scrollen'],
        'Rakamlarla REİS' => ['en' => 'REİS in numbers', 'de' => 'REİS in Zahlen'],
        'Galeri türü' => ['en' => 'Gallery type', 'de' => 'Galerieart'],
        'Sayfa içi gezinme' => ['en' => 'On-page navigation', 'de' => 'Seiteninterne Navigation'],
        'Önceki yorum' => ['en' => 'Previous review', 'de' => 'Vorherige Bewertung'],
        'Sonraki yorum' => ['en' => 'Next review', 'de' => 'Nächste Bewertung'],
        'İşlenebilen sac kalınlıkları' => ['en' => 'Processable sheet thicknesses', 'de' => 'Verarbeitbare Blechdicken'],
        'Harita: :yer' => ['en' => 'Map: :yer', 'de' => 'Karte: :yer'],
    ];

    public function up(): void
    {
        // Boş veritabanında (ilk kurulum) çevrilecek içerik ve metin yoktur; ikisini de ReisSeeder ekler.
        if (! Translation::query()->exists()) {
            return;
        }
        foreach (self::STRINGS as $key => $values) {
            foreach ($values as $lang => $value) {
                Translation::query()->firstOrCreate(['key' => $key, 'language_code' => $lang], ['group' => 'site', 'value' => $value]);
            }
        }
        DatabaseTranslationLoader::flush();

        Artisan::call('blocks:convert-html');
        echo Artisan::output();
    }

    public function down(): void
    {
        // Geri alınmaz: çevrimden sonra panelde yapılan düzenlemeler kaybolurdu. Eski içerik storage/app/backups altındadır.
    }
};
