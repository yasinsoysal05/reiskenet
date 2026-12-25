<?php

use App\Models\Post;
use App\Models\Redirect;
use App\Support\ForeignPosts;
use App\Support\PageCache;
use App\Support\StructuredData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Teknik SEO düzeltmeleri (mevcut içerikte):
 * - Blog yazılarında eski siteden (reiskenet.com.tr/images/…) çekilen görseller sitedeki kopyalarıyla değişir.
 * - R-Pro Run'ın eski adresleri yeni ürün sayfasına yönlenir.
 * - Sabit yapılandırılmış veri kayıtlardan üretilene bırakılır (StructuredData); videolar kalır.
 * - Başka dilin blogundaki yazılar kendi dillerine taşınır (ForeignPosts).
 * - posts.published_at: Google'a bildirilen gerçek yayın tarihi.
 *
 * İlk kurulumda içeriği ReisSeeder aynı kurallarla ekler. Değişen kayıtlar storage/app/backups altına yazılır.
 */
return new class extends Migration
{
    private const SCHEMA_TABLES = ['pages', 'products', 'product_categories'];

    private const RUN = 'r-pro-run-cati-kenet-makinesi';

    public function up(): void
    {
        if (! Schema::hasColumn('posts', 'published_at')) {
            Schema::table('posts', fn (Blueprint $table) => $table->timestamp('published_at')->nullable()->after('order'));
        }
        if (! DB::table('posts')->exists()) {
            return;
        }

        $this->backup();
        // Tasarımla gelen yazıların tarihi sıralama içindir (hepsi tam 10:00:00); panelden yazılanlarınki gerçektir.
        DB::table('posts')->whereNull('published_at')->whereTime('created_at', '!=', '10:00:00')->update(['published_at' => DB::raw('created_at')]);

        $images = $this->localImages();
        $this->redirectRun();
        foreach (self::SCHEMA_TABLES as $table) {
            foreach (DB::table($table)->whereNotNull('schema')->where('schema', '!=', '')->get(['id', 'schema']) as $row) {
                DB::table($table)->where('id', $row->id)->update(['schema' => StructuredData::withoutGenerated($row->schema)]);
            }
        }
        $foreign = (new ForeignPosts)->run();
        PageCache::flush();
        echo "  {$images} yazının görselleri siteye alındı; {$foreign->moved} yazı kendi diline taşındı, {$foreign->merged} kopya yönlendirildi.".PHP_EOL;
    }

    private function backup(): void
    {
        $data = ['posts' => DB::table('posts')->get(), 'postslugs' => DB::table('postslugs')->get(), 'redirects' => DB::table('redirects')->get()];
        foreach (self::SCHEMA_TABLES as $table) {
            $data[$table] = DB::table($table)->get(['id', 'schema']);
        }
        $file = 'backups/seo-'.now()->format('Ymd-His').'.json';
        throw_unless(
            Storage::disk('local')->put($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
            RuntimeException::class, 'Yedek yazılamadı: storage/app/'.$file
        );
        echo '  Eski kayıtlar: storage/app/'.$file.PHP_EOL;
    }

    /** Tasarımdaki kopyanın adının sonu, eski adresin md5'inin ilk 5 karakteridir. Kopyası olmayan tek görselin yerine tasarımın kullandığı konur. */
    private function localImages(): int
    {
        $swap = function (array $m) {
            $found = glob(public_path('site/img/canli/*-'.substr(md5($m[0]), 0, 5).'.webp'));
            $name = $found ? basename($found[0]) : (str_contains($m[0], '/151515.png-') ? 'cati-kenet-makineleri-a3cdc.webp' : null);

            return $name ? '/site/img/canli/'.$name : $m[0];
        };
        $replace = function ($value) use (&$replace, $swap) {
            if (is_array($value)) {
                return array_map($replace, $value);
            }

            return is_string($value) ? preg_replace_callback('#https://(?:www\.)?reiskenet\.com\.tr/images/product/[^"\s]+#', $swap, $value) : $value;
        };

        $count = 0;
        foreach (Post::withTrashed()->where('blocks', 'like', '%reiskenet.com.tr%')->get() as $post) {
            $blocks = $replace($post->blocks);
            if ($blocks !== $post->blocks) {
                $post->timestamps = false;
                $post->forceFill(['blocks' => $blocks])->saveQuietly();
                $count++;
            }
        }

        return $count;
    }

    private function redirectRun(): void
    {
        $category = 'cati-kenet-makineleri';
        $target = '/urunler/'.$category.'/'.self::RUN;
        // Ürünün adresi panelden değiştiyse Redirect::moved eski adresi zaten taşır; hedef yine doğru çalışır.
        foreach (['/urun/', '/', '/'.$category.'/'] as $prefix) {
            Redirect::query()->firstOrCreate(['url' => $prefix.self::RUN], ['redirect_url' => $target]);
        }
    }

    public function down(): void
    {
        // İçerik geri alınmaz (eski hâli storage/app/backups altındadır).
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('published_at'));
    }
};
