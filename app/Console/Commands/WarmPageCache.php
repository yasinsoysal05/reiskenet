<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Ziyaretçi sayfa önbelleğini ısıtır: site haritasındaki adresleri sırayla ister (web işçileri üretir, dosya izinleri sorun olmaz),
 * böylece dağıtım / içerik güncellemesinden sonraki ilk ziyaretçi yavaş sayfa görmez.
 */
class WarmPageCache extends Command
{
    protected $signature = 'site:isit {--sinir=300 : En çok kaç adres} {--bekle=60 : İstekler arası bekleme (ms)} {--taban= : Taban adres (varsayılan APP_URL)} {--gorseller : Sayfalarda geçen küçültülmüş görsel sürümlerini de iste (ilk istekte üretilirler)}';

    protected $description = 'Site haritasındaki sayfaları isteyerek ziyaretçi sayfa önbelleğini ısıtır';

    public function handle(): int
    {
        $base = rtrim((string) ($this->option('taban') ?: config('app.url')), '/');
        $urls = $this->collect($base.'/sitemap.xml');
        if ($urls === null) {
            $this->error('Site haritası alınamadı: '.$base.'/sitemap.xml');

            return self::FAILURE;
        }
        $urls = array_slice($urls, 0, max(1, (int) $this->option('sinir')));

        $stats = ['HIT' => 0, 'MISS' => 0, 'diğer' => 0, 'hata' => 0];
        $images = [];
        foreach ($urls as $url) {
            try {
                $response = Http::timeout(60)->withHeaders(['User-Agent' => 'REIS-isitma'])->get($url);
                $header = strtoupper((string) $response->header('X-Page-Cache'));
                $stats[$response->ok() ? (isset($stats[$header]) ? $header : 'diğer') : 'hata']++;
                if ($this->option('gorseller') && $response->ok() && preg_match_all('#/storage/v/\d+/[^"\'\s,)]+\.webp#', $response->body(), $found)) {
                    foreach ($found[0] as $path) {
                        $images[$path] = true;
                    }
                }
            } catch (\Throwable $e) {
                $stats['hata']++;
            }
            usleep(max(0, (int) $this->option('bekle')) * 1000);
        }
        $made = 0;
        foreach (array_keys($images) as $path) {
            try {
                $made += Http::timeout(120)->withHeaders(['User-Agent' => 'REIS-isitma'])->get($base.$path)->ok() ? 1 : 0;
            } catch (\Throwable $e) {
            }
            usleep(max(0, (int) $this->option('bekle')) * 1000);
        }
        $this->info(count($urls).' adres istendi: '.collect($stats)->map(fn ($n, $k) => $k.' '.$n)->implode(' · ').($images ? ' · görsel sürümü '.$made.'/'.count($images) : ''));

        return $stats['hata'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Site haritasındaki sayfa adresleri; harita bir indeks ise (sitemapindex) alt haritalar da gezilir. Alınamazsa null. */
    protected function collect(string $sitemap, int $depth = 0): ?array
    {
        $response = Http::timeout(30)->withHeaders(['User-Agent' => 'REIS-isitma'])->get($sitemap);
        if (! $response->ok()) {
            return null;
        }
        preg_match_all('#<loc>([^<]+)</loc>#', $response->body(), $m);
        $locs = array_values(array_unique(array_map('html_entity_decode', $m[1])));
        if (! str_contains($response->body(), '<sitemapindex') || $depth >= 2) {
            return $locs;
        }
        $urls = [];
        foreach ($locs as $child) {
            array_push($urls, ...($this->collect($child, $depth + 1) ?? []));
        }

        return array_values(array_unique($urls));
    }
}
