<?php

use App\Models\Setting;
use App\Support\PrimaryMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ana menüye "Ana Sayfa" ve galeri alt öğeleri, Ayarlar › Genel'e Telegram numarası. İlk kurulumda ikisini de ReisSeeder ekler. */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('menus')->exists()) {
            return;
        }
        Setting::query()->firstOrCreate(['option_name' => 'telegram'], ['option_value' => '+905313745065']);
        PrimaryMenu::run();
    }

    public function down(): void
    {
        // Menü ve ayar panelden düzenlenir; geri alınmaz.
    }
};
