<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Meta;
use App\Models\Page;
use App\Models\Path;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Traits\AdminSlugTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Panelde "İngilizce sürümünü oluştur": içeriğin bir kopyası hedef dilde TASLAK olarak açılır,
 * metinler elle çevrilir. Kopya ile kaynak language_connection_id ile bağlanır (grup no = kaynak id'si).
 *
 * - Bloklardaki site içi bağlantılar varsa hedef dildeki sayfalara çevrilir.
 * - Blog / ürün kategorisi, üst kategori ve üst sayfanın hedef dilde karşılığı yoksa onların da taslağı açılır.
 * - Blog listesi sayfasının adresi o dilin Kalıcı Bağlantılar önekiyle aynı olur.
 */
class LanguageVersions
{
    use AdminSlugTrait;

    /** @var list<Model> Bu işlemde ayrıca oluşturulan bağımlılıklar (bilgi mesajı için). */
    public array $created = [];

    /** model => [slug modeli, slug sütunu, slug tipi] */
    protected function slugInfo(Model $item): array
    {
        return match (true) {
            $item instanceof Page => ['Pageslug', 'pageslug_id', 'page'],
            $item instanceof Category => ['Categoryslug', 'categoryslug_id', $item->type],
            $item instanceof Post => ['Postslug', 'postslug_id', PostKind::normalize($item->type)],
        };
    }

    public function create(Model $source, string $lang): Model
    {
        abort_unless(Locales::exists($lang) && $lang !== $source->language_code, 422, 'Geçersiz dil.');

        return DB::transaction(fn () => $this->copy($source, $lang));
    }

    protected function copy(Model $source, string $lang): Model
    {
        if (! $source->language_connection_id) {
            $source->language_connection_id = $source->id;
            $source->saveQuietly();
        }
        if ($existing = Locales::versions($source)->get($lang)) {
            return $existing;
        }

        if ($source instanceof Product || $source instanceof ProductCategory) {
            return $this->copyProduct($source, $lang);
        }

        [$slugModel, $slugColumn, $slugType] = $this->slugInfo($source);

        $copy = $source->replicate([$slugColumn, 'meta_id', 'created_at', 'updated_at', 'deleted_at']);
        $copy->language_code = $lang;
        $copy->language_connection_id = $source->language_connection_id;
        $copy->status = 'draft';
        $copy->user_id = (int) (auth()->id() ?: $source->user_id);
        $copy->blocks = app(\App\Services\BlockService::class)->translateCategoryFields(
            $this->translateLinks($source->blocks ?? [], $source->language_code, $lang), $source->language_code, $lang
        );

        if ($source instanceof Page || $source instanceof Category) {
            $copy->parent_id = $source->parent_id ? $this->counterpartId($source->parent, $lang) : $source->parent_id;
        }
        if ($source instanceof Post && $source->category_id) {
            $copy->category_id = $this->counterpartId($source->category, $lang);
        }

        // Adresler liste sayfasının dilindeki karşılığından çözülür (/en/news/...): o dilde yoksa taslağı açılır.
        $listType = match (true) {
            $source instanceof Post => PostKind::listType($source->type), // blog yazısı → post_list
            $source instanceof Category && $source->type === 'post_category' => 'post_list',
            default => null,
        };
        if ($listType && ($listPage = Page::query()->where('type', $listType)->where('language_code', $source->language_code)->first())) {
            $this->counterpartId($listPage, $lang);
        }

        $meta = $source->meta_id ? Meta::find($source->meta_id) : null;
        if ($meta) {
            $metaCopy = $meta->replicate(['created_at', 'updated_at', 'deleted_at']);
            $metaCopy->user_id = (int) auth()->id();
            $metaCopy->save();
            $copy->meta_id = $metaCopy->id;
        } else {
            $copy->meta_id = 0;
        }

        $copy->{$slugColumn} = $this->GetSlug($slugModel, $copy, $slugType, $lang);
        $fixedSlug = match (true) {
            $copy instanceof Page && $copy->type === 'home' => 'home',
            $copy instanceof Page && $copy->type === 'post_list' => Path::lookup($copy->type, $lang)?->label,
            default => null,
        };
        if ($fixedSlug) {
            $this->updateSlug($slugModel, $slugType, $copy->{$slugColumn}, $fixedSlug);
        }

        $copy->saveQuietly();
        static::assignToSlug($slugModel, $copy->{$slugColumn}, $copy->id);

        return $copy;
    }

    /**
     * Ürün ve ürün kategorisi: adres (slug) ve SEO alanları kaydın kendi sütunlarındadır. Ürünün kategorisinin hedef dilde
     * karşılığı yoksa onun da taslağı açılır. Slug, dilde benzersiz olacak şekilde "-2", "-3" ile ayrılır.
     */
    protected function copyProduct(Model $source, string $lang): Model
    {
        $copy = $source->replicate(['created_at', 'updated_at', 'deleted_at']);
        $copy->language_code = $lang;
        $copy->language_connection_id = $source->language_connection_id;
        $copy->status = 'draft';
        $copy->user_id = (int) (auth()->id() ?: $source->user_id);
        $copy->blocks = app(\App\Services\BlockService::class)->translateCategoryFields(
            $this->translateLinks($source->blocks ?? [], $source->language_code, $lang), $source->language_code, $lang
        );
        if ($source instanceof Product) {
            $copy->product_category_id = $source->category ? $this->counterpartId($source->category, $lang) : null;
            $copy->related = null;
        }
        $base = $source->slug;
        $slug = $base;
        for ($i = 2; $source::query()->withTrashed()->where('language_code', $lang)->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        $copy->slug = $slug;
        $copy->saveQuietly();

        return $copy;
    }

    /** Bağımlılığın (kategori, üst sayfa) hedef dildeki kaydı; yoksa taslağı açılır. */
    protected function counterpartId(?Model $related, string $lang): ?int
    {
        if (! $related) {
            return null;
        }
        $version = Locales::versions($related)->get($lang);
        if (! $version) {
            $version = $this->copy($related, $lang);
            $this->created[] = $version;
        }

        return $version->id;
    }

    /** Blok verisindeki site içi bağlantıları (link alanları ve metin içi href'ler) hedef dile çevirir. */
    public function translateLinks($value, string $from, string $to)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->translateLinks($item, $from, $to);
            }

            return $value;
        }
        if (! is_string($value) || $value === '') {
            return $value;
        }
        if (str_starts_with($value, '/') && ! preg_match('/\s/', $value) && strlen($value) < 500) {
            return Locales::translateUrl($value, $from, $to);
        }
        if (str_contains($value, 'href="/')) {
            return preg_replace_callback('/href="(\/[^"]*)"/', fn ($m) => 'href="'.e(Locales::translateUrl(html_entity_decode($m[1]), $from, $to)).'"', $value);
        }

        return $value;
    }
}
