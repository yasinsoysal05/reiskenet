<?php

use App\Support\OldSitePosts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Eski sitede yayında olup yeni sitede bulunmayan iki blog yazısı (OldSitePosts). İlk kurulumda ReisSeeder ekler. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('posts')->exists()) {
            echo '  '.OldSitePosts::run().' yazı eklendi.'.PHP_EOL;
        }
    }

    public function down(): void
    {
        // İçerik geri alınmaz; yazılar panelden silinebilir.
    }
};
