<?php

use App\Support\ForeignPosts;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Yabancı dildeki yazılar yeniden denenir: 2026_12_25_100000, panelde açık duran ama blogu olmayan dilin blog sayfasını eklemiyordu.
 * Panelden kapatılmış dil açılmaz, yazıları olduğu yerde kalır.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('posts')->exists()) {
            return;
        }
        $foreign = (new ForeignPosts)->run();
        PageCache::flush();
        echo "  {$foreign->moved} yazı kendi diline taşındı, {$foreign->merged} kopya yönlendirildi.".PHP_EOL;
        foreach ($foreign->skipped as $lang => $count) {
            echo "  {$count} yazı taşınmadı: \"{$lang}\" dili kapalı ya da tanımlı değil.".PHP_EOL;
        }
    }

    public function down(): void
    {
        // İçerik geri alınmaz.
    }
};
