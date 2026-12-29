<?php

use App\Support\LanguagePrefix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Almanca adresler /ger yerine /de altında, ürün adreslerinde "-ger" eki yok; eski adresler 301 ile yenisine gider. İlk kurulumda aynı işi ReisSeeder yapar. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->exists()) {
            LanguagePrefix::german();
        }
    }

    public function down(): void
    {
        // Önek panelden (Ayarlar › Diller) değiştirilir; geri alınmaz.
    }
};
