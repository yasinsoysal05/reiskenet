<?php

use App\Support\Blocks\ProductHero;
use App\Support\MediaLibrary;
use App\Support\PageCache;
use App\Support\VideoEmbed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Ürün sayfasının üst alanı (görseller, video, özet, değerler, rozetler, broşür, not) ürün sütunlarından "product-hero" bloğuna,
 * seçili benzer ürünler "Ürün kartları" bloğuna taşınır. Ürün ve kategori görselleri dosya yolu yerine görsel kütüphanesi
 * kimliğiyle saklanır; kütüphanede olmayan görsel kütüphaneye eklenir. Eski kayıtlar storage/app/backups altına yazılır.
 */
return new class extends Migration
{
    private const TABLES = ['products', 'product_categories'];

    private const HERO_COLUMNS = [
        'eyebrow', 'summary', 'gallery', 'video_id', 'video_image', 'video_title', 'specs', 'badges', 'brochure', 'brochure_label', 'note', 'related',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (! Schema::hasColumn($name, 'cover_image_id')) {
                Schema::table($name, fn (Blueprint $table) => $table->unsignedBigInteger('cover_image_id')->nullable()->after('cover_image'));
            }
        }
        if (! Schema::hasColumn('products', 'cover_image')) {
            return; // yarıda kalan çalıştırma: içerik taşınmış, sütunlar silinmiş
        }

        $rows = collect(self::TABLES)->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()]);
        if ($rows->flatten(1)->isNotEmpty()) {
            $file = 'backups/products-'.now()->format('Ymd-His').'.json';
            throw_unless(
                Storage::disk('local')->put($file, json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
                RuntimeException::class, 'Yedek yazılamadı: storage/app/'.$file
            );
            DB::transaction(fn () => $rows->each(fn ($items, $table) => $items->each(fn ($row) => $this->convert($table, $row))));
            echo '  '.$rows['products']->count().' ürün ve '.$rows['product_categories']->count().' kategori taşındı. Eski kayıtlar: storage/app/'.$file.PHP_EOL;
        }

        Schema::table('product_categories', fn (Blueprint $table) => $table->dropColumn('cover_image'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn([...self::HERO_COLUMNS, 'cover_image']));
        PageCache::flush();
    }

    private function convert(string $table, object $row): void
    {
        $user = (int) ($row->user_id ?: DB::table('users')->orderBy('id')->value('id') ?: 1);
        $blocks = json_decode((string) $row->blocks, true) ?: [];
        if ($table === 'products' && ! in_array(ProductHero::TYPE, array_column($blocks, 'type'), true)) {
            $data = (array) $row;
            foreach (['gallery', 'specs', 'badges', 'related'] as $json) {
                $data[$json] = json_decode((string) $data[$json], true) ?: [];
            }
            $blocks = [ProductHero::block($data), ...ProductHero::withRelated($blocks, $data['related'])];
        }

        $missing = [];
        $blocks = MediaLibrary::convertBlocks($blocks, $user, $missing);
        $cover = $row->cover_image_id ?: MediaLibrary::idFor($row->cover_image, (string) ($row->cover_alt ?? ''), $user);
        if (! $cover && trim((string) $row->cover_image) !== '') {
            $missing[] = $row->cover_image;
        }
        foreach (array_unique($missing) as $path) {
            echo '  Görsel kütüphaneye alınamadı: '.$path.' ('.$table.' #'.$row->id.' '.$row->title.')'.PHP_EOL;
        }

        DB::table($table)->where('id', $row->id)->update([
            'cover_image_id' => $cover,
            'blocks' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ]);
    }

    /** Sütunlar geri gelir, üst alan bloktan sütunlara yazılır. Görseller kütüphane kimliğiyle kalır (eski kod da kimliği çözer). */
    public function down(): void
    {
        Schema::table('product_categories', fn (Blueprint $table) => $table->string('cover_image')->nullable());
        Schema::table('products', function (Blueprint $table) {
            foreach (['eyebrow', 'cover_image', 'video_image', 'video_title', 'brochure', 'brochure_label'] as $column) {
                $table->string($column)->nullable();
            }
            $table->string('video_id', 40)->nullable();
            foreach (['summary', 'note'] as $column) {
                $table->text($column)->nullable();
            }
            foreach (['gallery', 'specs', 'badges', 'related'] as $column) {
                $table->json($column)->nullable();
            }
        });

        foreach (DB::table('products')->get() as $row) {
            $blocks = collect(json_decode((string) $row->blocks, true) ?: []);
            $hero = $blocks->firstWhere('type', ProductHero::TYPE)['data'] ?? [];
            $text = fn (string $key) => ($hero[$key] ?? '') === '' ? null : $hero[$key];
            $json = fn ($value) => json_encode($value ?: [], JSON_UNESCAPED_UNICODE);
            DB::table('products')->where('id', $row->id)->update([
                'eyebrow' => $text('eyebrow'), 'summary' => $text('text'), 'note' => $text('note'), 'gallery' => $json($hero['gallery'] ?? []),
                'video_id' => VideoEmbed::parse($hero['video'] ?? '')['id'] ?? null, 'video_image' => $text('video_image'), 'video_title' => $text('video_title'),
                'specs' => $json($hero['specs'] ?? []), 'badges' => $json($hero['badges'] ?? []),
                'brochure' => $text('brochure'), 'brochure_label' => $text('brochure_label'),
                'related' => $json(array_map('intval', $blocks->firstWhere('type', 'product-cards')['data']['products'] ?? [])),
                'blocks' => $blocks->reject(fn ($block) => $block['type'] === ProductHero::TYPE)->values()->toJson(JSON_UNESCAPED_UNICODE),
            ]);
        }
        foreach (self::TABLES as $name) {
            DB::table($name)->update(['cover_image' => DB::raw('cover_image_id')]);
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('cover_image_id'));
        }
        PageCache::flush();
    }
};
