<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\Menu;
use App\Models\Meta;
use App\Models\Page;
use App\Models\Pageslug;
use App\Models\Post;
use App\Models\Postslug;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Translation;
use App\Models\User;
use App\Support\Locales;
use App\Support\PageCache;
use App\Support\TranslationKeys;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Reiskenet v3 tasarımının içeriği: ayarlar, ürün kategorileri, ürünler, sayfalar (TR / EN / DE), blog yazıları, menüler,
 * yönlendirmeler ve arayüz metinleri. Veri: database/seeders/data/reiskenet/*.json (tools/import_design.py üretir).
 *
 * Yeni kurulumda bir kez çalışır (php artisan migrate:fresh --seed). Panelde yapılan değişiklikler tekrar çalıştırınca
 * kaybolur; canlı veritabanında çalıştırmayın.
 */
class ReisSeeder extends Seeder
{
    protected string $dir;

    protected int $userId = 1;

    /** @var array<string, int> site yolu => medya kimliği */
    protected array $media = [];

    /** @var array<string, array<string, ProductCategory>> dil => [grup => kategori] */
    protected array $categories = [];

    /** @var array<int, array> kategori kimliği => tasarımdaki bloklar (ürünler oluşunca çözülür) */
    protected array $categoryBlocks = [];

    /** @var array<string, array<string, Product>> dil => [grup => ürün] */
    protected array $products = [];

    public function run(): void
    {
        $this->dir = database_path('seeders/data/reiskenet');
        $this->userId = (int) (User::query()->orderBy('id')->value('id') ?? 1);

        DB::transaction(function () {
            $this->settings();
            $this->productCategories();
            $this->products();
            $this->posts();
            $this->pages();
            $this->menus();
            $this->redirects();
            $this->translations();
        });

        Locales::flush();
        // Tasarımdan gelen HTML bölümleri panelde düzenlenen alanlı bölümlere çevrilir (ayarlar ve çeviriler hazır olmalı).
        Artisan::call('blocks:convert-html', ['--no-backup' => true]);
        $this->command?->line(trim(Artisan::output()));
        PageCache::flush();
    }

    protected function json(string $name): array
    {
        return json_decode((string) file_get_contents($this->dir.'/'.$name.'.json'), true) ?: [];
    }

    // ------------------------------------------------------------------ ayarlar

    protected function settings(): void
    {
        $values = [
            'site_name' => 'REİS Kenet Teknolojileri',
            'site_name_en' => 'REİS Standing Seam Technologies',
            'site_name_de' => 'REİS Stehfalz-Technologien',
            'site_phone' => '+90 (212) 320 20 69',
            'site_email' => 'info@reiskenet.com.tr',
            'whatsapp' => '902123202069',
            'site_indexing' => 'true',
            'sitemap' => 'true',
            'domain' => 'reiskenet.com.tr',
            'site_tagline' => 'Kenet Çatı Makineleri ve Ekipmanları',
            'site_tagline_en' => 'Standing Seam Roofing Machines & Equipment',
            'site_tagline_de' => 'Stehfalz-Dachmaschinen & Ausrüstung',
            'site_desc' => '18 yılı aşkın süredir çatı kenet makineleri, rulo açıcılar ve kenet çatı el aletleri üretiyoruz.',
            'site_desc_en' => 'For over 18 years we have been manufacturing standing seam machines, decoilers and standing seam hand tools.',
            'site_desc_de' => 'Seit über 18 Jahren fertigen wir Stehfalzmaschinen, Abwickelhaspeln und Stehfalz-Handwerkzeuge.',
            'site_address' => 'Konaklar Mah. Selvili Sk. No:1/2 4. Levent / İstanbul',
            'site_address_en' => 'Konaklar Mah. Selvili Sk. No:1/2 4. Levent / Istanbul',
            'site_address_de' => 'Konaklar Mah. Selvili Sk. No:1/2 4. Levent / Istanbul',
            'site_address_short' => '4. Levent / İstanbul',
            'site_address_short_en' => '4. Levent / Istanbul',
            'site_address_short_de' => '4. Levent / Istanbul',
            'whatsapp_text' => 'Merhaba, ürünleriniz hakkında detaylı bilgi almak istiyorum.',
            'whatsapp_text_en' => 'Hello, I would like detailed information about your products.',
            'whatsapp_text_de' => 'Guten Tag, ich hätte gern detaillierte Informationen zu Ihre Produkte.',
            'privacy_url' => '/kvkk',
            'privacy_url_en' => '/en/privacy-notice',
            'privacy_url_de' => '/ger/datenschutz',
            'catalog_url' => '/katalog-dokuman',
            'catalog_url_en' => '/en/catalogue',
            'catalog_url_de' => '/ger/catalogue',
        ];
        foreach ($values as $name => $value) {
            Setting::query()->updateOrInsert(['option_name' => $name], ['option_value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        }
    }

    // ------------------------------------------------------------------ medya

    /** Tasarımdaki görseli (public/site/...) medya kütüphanesine kopyalar; aynı dosya bir kez eklenir. */
    protected function media(?string $path, string $alt = ''): ?int
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        if (isset($this->media[$path])) {
            return $this->media[$path];
        }
        $source = public_path(ltrim($path, '/'));
        if (! is_file($source)) {
            return null;
        }
        $relative = 'uploads/reis/'.basename($source);
        if (! Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->put($relative, (string) file_get_contents($source));
        }
        $size = @getimagesize($source) ?: [null, null];

        $media = new Media;
        $media->title = Str::headline(pathinfo($source, PATHINFO_FILENAME));
        $media->alttext = $alt;
        $media->image = 'public/'.$relative;
        $media->width = $size[0];
        $media->height = $size[1];
        $media->size = filesize($source);
        $media->mime = File::mimeType($source);
        $media->user_id = $this->userId;
        $media->save();

        return $this->media[$path] = $media->id;
    }

    // ------------------------------------------------------------------ ürünler

    protected function productCategories(): void
    {
        $rows = collect($this->json('product_categories'))->sortBy(fn ($r) => $r['lang'] === Locales::base() ? 0 : 1);
        foreach ($rows as $row) {
            $category = new ProductCategory;
            $category->forceFill([
                'language_code' => $row['lang'],
                'title' => $row['title'],
                'menu_title' => $row['menu_title'] ?: null,
                'slug' => $row['slug'],
                'summary' => $row['summary'] ?: null,
                'cover_image' => $row['cover_image'] ?: null,
                'blocks' => [],
                'meta_title' => $row['meta_title'] ?: null,
                'meta_description' => $row['meta_description'] ?: null,
                'schema' => $row['schema'] ?: null,
                'status' => 'active',
                'order' => (int) $row['order'],
                'user_id' => $this->userId,
            ])->save();
            $category->language_connection_id = $this->categories[Locales::base()][$row['group']]->id ?? $category->id;
            $category->saveQuietly();
            $this->categories[$row['lang']][$row['group']] = $category;
            $this->categoryBlocks[$category->id] = $row['blocks'];
        }
    }

    protected function products(): void
    {
        $rows = collect($this->json('products'))->sortBy(fn ($r) => $r['lang'] === Locales::base() ? 0 : 1);
        $related = [];
        foreach ($rows as $row) {
            $product = new Product;
            $product->forceFill([
                'language_code' => $row['lang'],
                'product_category_id' => $this->categories[$row['lang']][$row['category']]->id ?? null,
                'title' => $row['title'],
                'short_title' => $row['short_title'] ?: null,
                'slug' => $row['slug'],
                'eyebrow' => $row['eyebrow'] ?: null,
                'summary' => $row['summary'] ?: null,
                'card_text' => $row['card_text'] ?: null,
                'menu_note' => $row['menu_note'] ?: null,
                'cover_image' => $row['cover_image'] ?: null,
                'cover_alt' => $row['cover_alt'] ?: null,
                'card_photo' => (bool) ($row['card_photo'] ?? false),
                'gallery' => $row['gallery'],
                'video_id' => $row['video_id'] ?: null,
                'video_image' => $row['video_image'] ?: null,
                'video_title' => $row['video_title'] ?: null,
                'specs' => $row['specs'],
                'badges' => $row['badges'],
                'brochure' => $row['brochure'] ?: null,
                'brochure_label' => $row['brochure_label'] ?: null,
                'note' => $row['note'] ?: null,
                'blocks' => [],
                'meta_title' => $row['meta_title'] ?: null,
                'meta_description' => $row['meta_description'] ?: null,
                'schema' => $row['schema'] ?: null,
                'status' => 'active',
                'show_in_menu' => true,
                'order' => (int) $row['order'],
                'user_id' => $this->userId,
            ])->save();
            $product->language_connection_id = $this->products[Locales::base()][$row['group']]->id ?? $product->id;
            $product->saveQuietly();
            $this->products[$row['lang']][$row['group']] = $product;
            $related[] = [$product, $row['related_urls'] ?? [], $row['blocks']];
        }

        // Benzer ürünler (adres → kimlik) ve bloklar: tüm ürünler oluştuktan sonra.
        foreach ($related as [$product, $urls, $blocks]) {
            $byUrl = collect($this->products[$product->language_code])->keyBy(fn (Product $p) => $p->url());
            $product->related = collect($urls)->map(fn ($url) => $byUrl->get($url)?->id)->filter()->values()->all() ?: null;
            $product->blocks = $this->blocks($blocks, $product->language_code);
            $product->saveQuietly();
        }
        foreach ($this->categories as $lang => $categories) {
            foreach ($categories as $category) {
                $category->blocks = $this->blocks($this->categoryBlocks[$category->id] ?? [], $lang);
                $category->saveQuietly();
            }
        }
    }

    /**
     * Blok kimlikleri ve veriden gelen alanlar: ürün kartlarının kategorisi (EN/DE'de "@product:/en/product/x" → o ürünün
     * kategorisi), galeri ve video listeleri.
     */
    protected function blocks(array $blocks, string $lang): array
    {
        $out = [];
        foreach ($blocks as $block) {
            $data = (array) ($block['data'] ?? []);
            if ($block['type'] === 'product-cards' && str_starts_with((string) ($data['category'] ?? ''), '@product:')) {
                $slug = Str::afterLast(substr($data['category'], 9), '/');
                $product = collect($this->products[$lang] ?? [])->first(fn (Product $p) => $p->slug === $slug);
                $data['category'] = $product?->category?->slug ?? '';
            }
            if ($block['type'] === 'blog-latest' && isset($data['post_slugs'])) {
                $slugs = (array) $data['post_slugs'];
                unset($data['post_slugs']);
                $ids = Postslug::query()->where('lang', $lang)->whereIn('url', $slugs)->pluck('item_id', 'url');
                $data['posts'] = collect($slugs)->map(fn ($slug) => $ids[$slug] ?? null)->filter()->values()->all();
            }
            if ($block['type'] === 'gallery' && ($data['source'] ?? '') === 'gallery') {
                $data = ['items' => array_map(fn ($g) => ['image' => $g['image'], 'alt' => ''], $this->json('gallery'))];
            }
            if ($block['type'] === 'videos' && ($data['source'] ?? '') === 'videos') {
                $videos = collect($this->json('videos'));
                $own = $videos->where('lang', $lang);
                $data = ['items' => ($own->isNotEmpty() ? $own : $videos->where('lang', Locales::base()))->map(fn ($v) => [
                    'title' => $v['title'], 'youtube' => $v['youtube_id'], 'image' => $v['image'], 'is_short' => (bool) $v['is_short'],
                ])->values()->all()];
            }
            $out[] = ['id' => 'b_'.Str::lower(Str::random(10)), 'type' => $block['type'], 'data' => $data];
        }

        return $out;
    }

    // ------------------------------------------------------------------ sayfalar

    protected function pages(): void
    {
        $rows = collect($this->json('pages'))->sortBy(fn ($r) => $r['lang'] === Locales::base() ? 0 : 1);
        $groups = [];
        $order = 0;
        foreach ($rows as $row) {
            $type = $row['group'] === 'urunler' ? 'product_list' : $row['type'];
            // Adres kaydı önce açılır: PageObserver oluşturma anında kaydı sayfaya bağlar.
            $slug = new Pageslug;
            $slug->forceFill(['url' => $type === 'home' ? 'home' : $row['slug'], 'type' => 'page', 'lang' => $row['lang']])->save();
            $page = new Page;
            $page->forceFill([
                'language_code' => $row['lang'],
                'parent_id' => null,
                'title' => $row['title'],
                'type' => $type,
                'blocks' => $this->blocks($row['blocks'], $row['lang']),
                'schema' => $row['schema'] ?: null,
                'status' => 'active',
                'show_in_menu' => 0,
                'order' => ++$order,
                'user_id' => $this->userId,
                'meta_id' => $this->meta($row['meta_title'] ?? '', $row['meta_description'] ?? ''),
                'cover_image_id' => $this->media($row['og_image'] ?? null),
                'pageslug_id' => $slug->id,
            ])->save();
            $slug->forceFill(['item_id' => $page->id])->save();
            $page->language_connection_id = $groups[$row['group']] ??= $page->id;
            $page->saveQuietly();
        }
    }

    protected function meta(string $title, string $description): int
    {
        if (trim($title) === '' && trim($description) === '') {
            return 0;
        }
        $meta = new Meta;
        $meta->forceFill(['title' => $title, 'description' => $description, 'keywords' => '', 'user_id' => $this->userId])->save();

        return $meta->id;
    }

    // ------------------------------------------------------------------ blog

    protected function posts(): void
    {
        $rows = collect($this->json('posts'));
        foreach ($rows->groupBy('lang') as $lang => $posts) {
            foreach ($posts->values() as $i => $row) {
                $slug = new Postslug;
                $slug->forceFill(['url' => $row['slug'], 'type' => 'post', 'lang' => $lang])->save();
                $post = new Post;
                $post->forceFill([
                    'language_code' => $lang,
                    'title' => $row['title'],
                    'summary' => $row['summary'] ?: null,
                    'tag' => $row['tag'] ?: null,
                    'body_lang' => $row['body_lang'] ?: null,
                    'show_in_list' => (bool) $row['in_list'],
                    'blocks' => [['id' => 'b_'.Str::lower(Str::random(10)), 'type' => 'rich-text', 'data' => ['title' => '', 'content' => $row['html']]]],
                    'type' => 'post',
                    'status' => 'active',
                    'order' => (int) $row['order'],
                    'category_id' => null,
                    'user_id' => $this->userId,
                    'meta_id' => $this->meta($row['meta_title'] ?? '', $row['meta_description'] ?? ''),
                    'cover_image_id' => $this->media($row['cover_image'] ?? null),
                    'banner_image_id' => $this->media($row['hero_image'] ?? null),
                    'postslug_id' => $slug->id,
                    // Liste sırası tasarımdaki gibi kalsın: ilk yazı en yeni.
                    'created_at' => now()->subDays($i)->startOfDay()->addHours(10),
                    'updated_at' => now(),
                ])->save();
                $slug->forceFill(['item_id' => $post->id])->save();
            }
        }
    }

    // ------------------------------------------------------------------ menüler, yönlendirmeler

    protected function menus(): void
    {
        foreach ($this->json('menus') as $row) {
            $menu = new Menu;
            $menu->forceFill([
                'language_code' => $row['lang'],
                'location' => $row['location'],
                'title' => $row['title'],
                'type' => 'link',
                'url' => $row['url'],
                'position' => (int) $row['position'],
                'parent_id' => 0,
                'route_id' => 0,
                'user_id' => $this->userId,
            ])->save();
        }
    }

    protected function redirects(): void
    {
        foreach ($this->json('redirects') as $row) {
            if (Redirect::query()->where('url', $row['from'])->exists()) {
                continue;
            }
            $redirect = new Redirect;
            $redirect->forceFill(['url' => $row['from'], 'redirect_url' => $row['to']])->save();
        }
    }

    // ------------------------------------------------------------------ arayüz metinleri

    /**
     * Şablonlardaki __('...') metinlerinin EN / DE karşılıkları: önce elle yazılmış liste (ui-strings.json), sonra tasarımın
     * çeviri sözlüğü (dictionary.json). Karşılığı bulunamayan metin panelde "Çevirisi eksik" olarak görünür.
     */
    protected function translations(): void
    {
        $manual = $this->json('ui-strings');
        $dictionary = $this->json('dictionary');
        $rows = [];
        foreach (TranslationKeys::all(true) as $key) {
            foreach (['en', 'de'] as $lang) {
                $value = $manual[$key][$lang] ?? $dictionary[$key][$lang] ?? null;
                if ($value !== null && $value !== '') {
                    $rows[] = ['group' => 'site', 'key' => $key, 'language_code' => $lang, 'value' => $value, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            Translation::query()->insert($chunk);
        }
        TranslationKeys::all(true);
        \App\Support\DatabaseTranslationLoader::flush();
    }
}
