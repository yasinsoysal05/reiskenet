<?php

use App\Support\ForeignPosts;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Yabancı dildeki yazılar yeniden denenir: 2026_12_25_100000, panelde kapalı duran bir dilin (ör. Fransızca) yazılarını taşımadan
 * bırakıyordu. Taşınacak yazı yoksa bir şey yapmaz.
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
            echo "  {$count} yazı taşınmadı: \"{$lang}\" dili kapalı ve yayında sayfaları var ya da tanımlı değil.".PHP_EOL;
        }
    }

    public function down(): void
    {
        // İçerik geri alınmaz.
    }
};
