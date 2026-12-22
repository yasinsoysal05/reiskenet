<?php

namespace App\Console\Commands;

use App\Support\Blocks\HtmlBlockConverter;
use App\Support\PageCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Sayfa, ürün ve ürün kategorilerindeki "HTML bölümü" bloklarını alanlı bloklara çevirir (bkz. HtmlBlockConverter).
 * Tekrar çalıştırılabilir: yalnızca HTML bloklarına dokunur. Değişen kayıtların eski blokları storage/app/backups altına yazılır.
 */
class ConvertHtmlBlocks extends Command
{
    protected $signature = 'blocks:convert-html {--dry-run : Kaydetmeden yalnızca raporla} {--no-backup : Eski içeriği yedekleme (ilk kurulum)}';

    protected $description = 'HTML bölümlerini panelden düzenlenebilir alanlı bölümlere çevirir';

    public function handle(HtmlBlockConverter $converter): int
    {
        $backup = [];
        $updates = [];
        $converted = 0;
        $kept = [];
        foreach (['pages', 'products', 'product_categories'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->orderBy('id')->get(['id', 'language_code', 'title', 'blocks']) as $row) {
                $blocks = json_decode((string) $row->blocks, true);
                if (! is_array($blocks) || ! in_array('html', array_column($blocks, 'type'), true)) {
                    continue;
                }
                $result = $converter->convertAll($blocks, $row->language_code);
                $converted += $result['converted'];
                foreach ($result['kept'] as $reason) {
                    $kept[] = $table.' #'.$row->id.' '.$row->title.' — '.$reason;
                }
                if ($result['converted'] > 0) {
                    $backup[] = ['table' => $table, 'id' => $row->id, 'blocks' => $blocks];
                    $updates[] = [$table, $row->id, json_encode($result['blocks'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)];
                }
            }
        }

        if ($updates && ! $this->option('dry-run')) {
            // Yedek yazılamazsa içeriğe dokunulmaz.
            $file = $this->option('no-backup') ? null : 'backups/html-blocks-'.now()->format('Ymd-His').'.json';
            throw_unless(
                ! $file || Storage::disk('local')->put($file, json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
                \RuntimeException::class, 'Yedek yazılamadı: storage/app/'.$file
            );
            DB::transaction(function () use ($updates) {
                foreach ($updates as [$table, $id, $blocks]) {
                    DB::table($table)->where('id', $id)->update(['blocks' => $blocks]);
                }
            });
            PageCache::flush();
            if ($file) {
                $this->info('Eski içerik: storage/app/'.$file);
            }
        }

        $this->info($converted.' HTML bölümü alanlı bölüme çevrildi'.($this->option('dry-run') ? ' (kaydedilmedi)' : '').'; '.count($kept).' bölüm HTML olarak kaldı.');
        foreach ($kept as $line) {
            $this->warn('  '.$line);
        }

        return self::SUCCESS;
    }
}
