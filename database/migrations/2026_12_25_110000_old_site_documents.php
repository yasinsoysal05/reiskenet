<?php

use App\Http\Middleware\CheckRedirectUrl;
use App\Models\Redirect;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Eski sitenin (reiskenet.com.tr) PDF'leri:
 * - Eski adresleri sitedeki kopyalarına 301 ile gider (old-files.json; ilk kurulumda ReisSeeder ekler).
 * - İngilizce / Almanca ürün ve katalog sayfalarındaki Türkçe R-Pro broşürünün yerine o dilin kataloğu konur.
 *   Panelden başka dosya seçilmiş sayfalara dokunulmaz.
 */
return new class extends Migration
{
    private const BROCHURE = '/site/dokuman/r-pro-brosur.pdf';

    private const CATALOGUES = [
        'en' => ['/site/dokuman/r-pro-catalogue-2026-en.pdf', 'PDF · 2.7 MB'],
        'de' => ['/site/dokuman/r-pro-katalog-2026-de.pdf', 'PDF · 2,1 MB'],
    ];

    public function up(): void
    {
        if (! DB::table('pages')->exists()) {
            return;
        }
        $files = json_decode(file_get_contents(database_path('seeders/data/reiskenet/old-files.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($files as $from => $to) {
            Redirect::query()->firstOrCreate(['url' => $from], ['redirect_url' => $to]);
        }

        $count = 0;
        foreach (['pages', 'products'] as $table) {
            foreach (self::CATALOGUES as $lang => [$file, $size]) {
                foreach (DB::table($table)->where('language_code', $lang)->where('blocks', 'like', '%r-pro-brosur.pdf%')->get(['id', 'blocks']) as $row) {
                    $blocks = json_decode($row->blocks, true);
                    if (! is_array($blocks)) {
                        continue;
                    }
                    $new = $this->swap($blocks, $file, $size);
                    if ($new !== $blocks) {
                        DB::table($table)->where('id', $row->id)->update(['blocks' => json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]);
                        $count++;
                    }
                }
            }
        }
        Cache::forget(CheckRedirectUrl::CACHE_KEY);
        PageCache::flush();
        echo '  '.count($files).' eski PDF adresi yönlendirildi; '.$count.' İngilizce / Almanca sayfa kendi dilinin kataloğuna bağlandı.'.PHP_EOL;
    }

    private function swap(array $data, string $file, string $size): array
    {
        $card = in_array(self::BROCHURE, $data, true);
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->swap($value, $file, $size);
            } elseif ($value === self::BROCHURE) {
                $data[$key] = $file;
            } elseif ($card && $key === 'tag' && in_array($value, ['PDF · 4.7 MB', 'PDF · 4,7 MB'], true)) {
                $data[$key] = $size;
            }
        }

        return $data;
    }

    public function down(): void
    {
        // İçerik geri alınmaz.
    }
};
