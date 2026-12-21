<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Support\MediaProcessor;
use Illuminate\Console\Command;

/** Medya kütüphanesindeki görsellerin boyut bilgisini ve editör küçük resimlerini üretir (dosyalara dokunmaz). */
class OptimizeMedia extends Command
{
    protected $signature = 'media:optimize {--force : Küçük resimleri yeniden üret}';

    protected $description = 'Medya kütüphanesi için boyut bilgisini ve küçük resimleri (WebP) üretir';

    public function handle(): int
    {
        $total = Media::count();
        $bar = $this->output->createProgressBar($total);
        $missing = 0;

        Media::query()->orderBy('id')->chunkById(50, function ($medias) use ($bar, &$missing) {
            foreach ($medias as $media) {
                $relative = MediaProcessor::relative($media->image);
                if (! is_file(MediaProcessor::absolute($relative))) {
                    $missing++;
                } else {
                    MediaProcessor::describeFile($media, $relative);
                    if ($this->option('force')) {
                        MediaProcessor::makeThumb($relative, true);
                    }
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->info("{$total} kayıt işlendi".($missing ? ", {$missing} dosya diskte bulunamadı." : '.'));

        return self::SUCCESS;
    }
}
