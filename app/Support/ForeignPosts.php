<?php

namespace App\Support;

use App\Models\Language;
use App\Models\Menu;
use App\Models\Meta;
use App\Models\Page;
use App\Models\Pageslug;
use App\Models\Path;
use App\Models\Post;
use App\Models\Postslug;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Translation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Başka dilin blogunda duran yazıları (ör. Türkçe blogdaki Fransızca yazı) kendi dillerinin bloguna taşır; eski adres 301 ile yenisine
 * gider. Yazı o dilde zaten varsa kopya Çöp Kutusu'na alınır. Sitede olmayan diller (fr, ru, hr) yalnızca blogla açılır: ana sayfaları
 * yoktur, menüde ve butonlarda İngilizce sayfalar kullanılır (Locales::fallback()).
 *
 * Seed'de, 2026_12_25_100000 ve 2026_12_25_130000 migration'larında çalışır; yeniden çalıştırmak zararsızdır. Veri: seeders/data/reiskenet/blog-languages.json.
 */
class ForeignPosts
{
    private array $data;

    public int $moved = 0;

    public int $merged = 0;

    /** @var array<string, int> açılamadığı için yazıları taşınmayan diller (kod => yazı sayısı) */
    public array $skipped = [];

    public function __construct()
    {
        $this->data = json_decode((string) file_get_contents(database_path('seeders/data/reiskenet/blog-languages.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function run(): static
    {
        DB::transaction(function () {
            // Temel dildekiler önce: aynı yazının birden çok kopyası varsa temiz metinli olan taşınır.
            $posts = Post::query()->where('type', PostKind::NEWS)->inOtherLanguage()->with('postslug')->orderBy('order')->orderBy('id')->get()
                ->filter(fn (Post $post) => $post->postslug)->sortBy(fn (Post $post) => Locales::isBase($post->language_code) ? 0 : 1);
            foreach ($posts as $post) {
                if ($this->ready($post->body_lang) || $this->addLanguage($post->body_lang)) {
                    $this->move($post, $post->body_lang);
                } else {
                    $this->skipped[$post->body_lang] = ($this->skipped[$post->body_lang] ?? 0) + 1;
                }
            }
            $this->connect();
        });
        $this->flush();

        return $this;
    }

    private function move(Post $post, string $lang): void
    {
        $old = $post->url();
        $same = Post::query()->where('type', PostKind::NEWS)->where('language_code', $lang)->inOwnLanguage()->with('postslug')->get()
            ->first(fn (Post $other) => $other->postslug && ($other->postslug->url === $post->postslug->url || Str::lower(trim($other->title)) === Str::lower(trim($post->title))));
        if ($same) {
            Redirect::moved($old, $same->url());
            $post->delete();
            $this->merged++;

            return;
        }

        $post->postslug->forceFill(['lang' => $lang])->save();
        $post->forceFill(['language_code' => $lang, 'body_lang' => null, 'show_in_list' => true, 'category_id' => null, 'language_connection_id' => null])->saveQuietly();
        Redirect::moved($old, $post->url());
        $this->moved++;
    }

    /** Aynı yazının dillerdeki karşılıklarını bağlar (hreflang + dil seçici). Panelden bağlanmış yazıya dokunulmaz. */
    private function connect(): void
    {
        foreach ($this->data['translations'] as $group) {
            $posts = collect($group)->map(function (string $key) {
                [$lang, $slug] = explode(':', $key, 2);

                return Post::query()->where('language_code', $lang)->whereIn('id', Postslug::query()->where('lang', $lang)->where('url', $slug)->pluck('item_id'))->first();
            })->filter()->filter(fn (Post $post) => ! $post->language_connection_id || Locales::versions($post)->count() === 1);
            if ($posts->count() > 1) {
                Post::query()->whereKey($posts->pluck('id'))->toBase()->update(['language_connection_id' => $posts->first()->id]);
            }
        }
    }

    // ------------------------------------------------------------------ yalnızca bloglu dil

    /** Dil açık ve blogu var mı? */
    private function ready(string $code): bool
    {
        return Locales::exists($code) && $this->hasPage($code, 'post_list');
    }

    private function hasPage(string $code, ?string $type = null): bool
    {
        return Page::query()->where('language_code', $code)->where('status', 'active')->when($type, fn ($query) => $query->where('type', $type))->exists();
    }

    /**
     * Dil yoksa eklenir. Panelde içeriksiz duran (ör. eklenip kapatılmış) dil de blogla açılır; yayında sayfası olan kapalı dil açılmaz,
     * yoksa kapatılan sayfalar da yayına girerdi.
     */
    private function addLanguage(string $code): bool
    {
        $info = collect($this->data['languages'])->firstWhere('code', $code);
        $language = Language::query()->where('language_code', $code)->first();
        if (! $info || (! $language && Language::query()->where('prefix', $code)->exists()) || ($language && ! $language->is_active && $this->hasPage($code))) {
            return false;
        }

        if ($language) {
            $language->forceFill(['is_active' => true])->save();
        } else {
            (new Language)->forceFill([
                'language_code' => $code, 'prefix' => $code, 'title' => $info['title'], 'locale' => $info['locale'], 'flag' => $code,
                'base' => false, 'is_active' => true, 'order' => (int) Language::max('order') + 1,
            ])->save();
        }
        foreach (Path::query()->where('language_code', 'en')->get() as $path) {
            Path::query()->firstOrCreate(['type' => $path->type, 'language_code' => $code], ['label' => $path->label, 'path_type_id' => $path->path_type_id]);
        }
        foreach ($info['settings'] as $name => $value) {
            if (! Setting::query()->where('option_name', $name.'_'.$code)->exists()) {
                (new Setting)->forceFill(['option_name' => $name.'_'.$code, 'option_value' => $value])->save();
            }
        }
        foreach ($this->data['strings'] as $key => $values) {
            Translation::query()->firstOrCreate(['key' => $key, 'language_code' => $code], ['group' => 'site', 'value' => $values[$code]]);
        }
        $this->flush();

        $user = (int) (DB::table('users')->orderBy('id')->value('id') ?? 1);
        $menu = Menu::query()->where('language_code', $code)->where('location', 'primary')->exists() ? [] : $info['menu'];
        foreach ($menu as $i => [$title, $url]) {
            (new Menu)->forceFill([
                'language_code' => $code, 'location' => 'primary', 'title' => $title, 'type' => 'link', 'url' => $url,
                'position' => $i + 1, 'parent_id' => 0, 'route_id' => 0, 'user_id' => $user,
            ])->save();
        }
        $this->addListPage($code, $info['page'], $user);

        return true;
    }

    /** Blog listesi: İngilizce blog sayfasının düzeni, o dilin metinleriyle. */
    private function addListPage(string $code, array $text, int $user): void
    {
        $source = Page::query()->where('type', 'post_list')->where('language_code', 'en')->first();
        if (! $source || $this->hasPage($code, 'post_list')) {
            return;
        }
        // Dil çubuğundan açılmış taslak blog sayfası (İngilizce kopya) varsa yerini hazır sayfa alır; taslak Çöp Kutusu'na gider.
        $draft = Page::query()->where('type', 'post_list')->where('language_code', $code)->with('pageslug')->first();
        $url = $draft?->pageslug?->url ?: (Path::lookup('post_list', $code)?->label ?: 'blog');
        $draft?->delete();
        if (! $source->language_connection_id) {
            $source->forceFill(['language_connection_id' => $source->id])->saveQuietly();
        }
        $title = $this->data['strings']['Blog'][$code];
        $phrase = fn (string $key) => $this->data['strings'][$key][$code];
        $blocks = array_map(function (array $block) use ($text, $title, $phrase) {
            if ($block['type'] === 'page-header') {
                $block['data'] = ['eyebrow' => $text['eyebrow'], 'title' => $title, 'text' => $text['text']] + $block['data'];
            }
            if ($block['type'] === 'cta-band') {
                $block['data']['title'] = $phrase('Projeniz için doğru makineyi birlikte seçelim');
                $block['data']['text'] = $phrase('Malzemenizi ve tava boyunuzu anlatın, size uygun modeli aynı gün bildirelim.');
                $labels = [$phrase('Bilgi alın'), $phrase("WhatsApp'tan yazın"), $phrase('Ürünleri incele')];
                foreach ($block['data']['buttons'] ?? [] as $i => $button) {
                    $block['data']['buttons'][$i]['label'] = $labels[$i] ?? $button['label'];
                }
            }

            return $block;
        }, $source->blocks ?? []);

        $meta = new Meta;
        $meta->forceFill(['title' => $text['meta_title'], 'description' => $text['meta_description'], 'keywords' => '', 'user_id' => $user])->save();
        $slug = new Pageslug;
        $slug->forceFill(['url' => $url, 'type' => 'page', 'lang' => $code])->save();
        $page = $source->replicate(['pageslug_id', 'meta_id', 'schema', 'created_at', 'updated_at', 'deleted_at']);
        $page->forceFill([
            'language_code' => $code, 'title' => $title, 'blocks' => $blocks, 'schema' => null, 'status' => 'active', 'meta_id' => $meta->id,
            'pageslug_id' => $slug->id, 'user_id' => $user,
        ])->saveQuietly();
        $slug->forceFill(['item_id' => $page->id])->save();
    }

    private function flush(): void
    {
        Path::flushMemo();
        DatabaseTranslationLoader::flush();
        Locales::flush();
        SiteNavigation::flush();
    }
}
