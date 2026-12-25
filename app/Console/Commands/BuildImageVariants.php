<?php

namespace App\Console\Commands;

use App\Support\ImageVariants;
use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;

/**
 * Sitedeki görseller (≥ 12 KB jpg / png / webp; yüklenenler ve tasarımın site/img klasörü) için küçültülmüş WebP sürümlerini önceden üretir; böylece hiçbir ziyaretçi
 * "sürüm hazır değil" durumuna (özgün büyük dosyaya yönlendirilme) denk gelmez. Yeni dosyalar önce; kesilebilir, yeniden çalıştırılabilir.
 * Sunucuda düşük öncelikle çalıştırın: `nice -n 19 php artisan images:variants`.
 */
class BuildImageVariants extends Command
{
    protected $signature = 'images:variants {--genislik=160,320,480,640,800,1000,1600 : Üretilecek genişlikler (virgülle)} {--sure=0 : En çok kaç dakika çalışsın (0 = sınırsız)} {--bekle=20 : Dosyalar arası bekleme (ms)} {--sinir=0 : En çok kaç dosya (0 = hepsi)} {--klasor=uploads : Taranacak yükleme klasörü (`uploads/…`); varsayılanda site/img de taranır}';

    protected $description = 'Ağır görseller için küçültülmüş WebP sürümlerini önceden üretir';

    public function handle(): int
    {
        ini_set('memory_limit', '1G');
        $widths = array_values(array_filter(array_map(fn ($w) => ImageVariants::snap((int) $w), explode(',', (string) $this->option('genislik')))));
        $deadline = (int) $this->option('sure') > 0 ? time() + (int) $this->option('sure') * 60 : null;
        $limit = (int) $this->option('sinir');

        $folder = trim((string) $this->option('klasor'), '/');
        abort_unless($folder === 'uploads' || str_starts_with($folder, 'uploads/'), 1, 'Klasör uploads/ altında olmalı.');
        $roots = array_filter([ImageVariants::source($folder), $folder === 'uploads' ? ImageVariants::source('site/img') : null], 'is_dir');
        $files = [];
        foreach ((new Finder)->files()->in($roots)->name('/\.(jpe?g|png|webp)$/i')->exclude('thumbs')->size('>= 12K') as $file) {
            $files[$file->getMTime().'|'.$file->getPathname()] = $file->getPathname();
        }
        krsort($files); // en yeni dosyalar önce
        $this->info(count($files).' görsel × '.count($widths).' genişlik ('.implode(', ', $widths).')');

        $made = $skipped = $failed = 0;
        foreach ($files as $path) {
            if ($deadline && time() > $deadline) {
                $this->warn('Süre doldu; kalan dosyalar bir sonraki çalıştırmada üretilir.');
                break;
            }
            if ($limit && ($made + $failed) >= $limit) {
                break;
            }
            $relative = ltrim(str_replace([storage_path('app/public'), public_path()], '', $path), '/');
            [$original] = ImageVariants::info($relative);
            foreach ($widths as $width) {
                if ($original > 0 && $width > $original * .9) {
                    continue; // şablonlar özgünden büyük sürüm istemez
                }
                if (is_file(ImageVariants::path($width, $relative))) {
                    $skipped++;

                    continue;
                }
                ImageVariants::generate($width, $relative) ? $made++ : $failed++;
            }
            usleep(max(0, (int) $this->option('bekle')) * 1000);
        }
        $this->info("Üretilen {$made} · zaten vardı {$skipped} · başarısız {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
