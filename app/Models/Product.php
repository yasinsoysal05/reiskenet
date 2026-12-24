<?php

namespace App\Models;

use App\Services\BlockService;
use App\Support\Blocks\ProductHero;
use App\Support\Locales;
use App\Support\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * Ürün. Kayıtta ad, adres, kategori, kart / menü bilgileri ve SEO durur; sayfanın tamamı blok editöründen gelir. Üst alan
 * (galeri, video, özet, öne çıkan değerler, rozetler, broşür) "product-hero" bloğudur, bkz. hero().
 *
 * Adres: {dil öneki}/{ürün öneki}/{slug}; önek `paths` tablosunda `product` tipindedir ve "{category}"
 * yer tutucusu kategorinin adresiyle değişir (tr "urunler/{category}" → /urunler/cati-kenet-makineleri/r-pro-25…;
 * en "product" → /en/product/r-pro-25…).
 *
 * cover_image_id: görsel kütüphanesi kaydı (medias.id).
 */
class Product extends Model
{
    use SoftDeletes;

    public $multiVariable = 'products';

    public $singleVariable = 'product';

    protected $guarded = ['id'];

    protected $casts = [
        'blocks' => 'array',
        'show_in_menu' => 'boolean',
        'card_photo' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeLang($query, ?string $lang = null)
    {
        return $query->where('language_code', $lang ?? Locales::current());
    }

    public function link(): string
    {
        $label = trim((string) (Path::lookup('product', $this->language_code)?->label ?? 'urunler/{category}'), '/');
        $category = $this->category;
        if (str_contains($label, '{category}')) {
            $label = str_replace('{category}', (string) ($category?->slug ?? ''), $label);
            if (! $category && ProductCategory::pathLabel($this->language_code) !== '') {
                $label = ProductCategory::pathLabel($this->language_code);
            }
        }
        $label = trim(preg_replace('#/+#', '/', $label), '/');
        $parts = array_filter([Locales::prefix($this->language_code), $label, $this->slug], fn ($p) => $p !== '');

        return implode('/', $parts);
    }

    public function url(): string
    {
        return '/'.$this->link();
    }

    /** Kartlardaki küçük etiketler (menü notu "245 kg · 9 m/dk" → ["245 kg", "9 m/dk"]). */
    public function chips(): array
    {
        return array_values(array_filter(array_map('trim', explode('·', (string) $this->menu_note))));
    }

    public function name(): string
    {
        return $this->short_title ?: $this->title;
    }

    /** Kart / menü görseli: kapak, yoksa galerinin ilk görseli. */
    public function coverUrl(): string
    {
        return Site::media($this->cover_image_id) ?: Site::media($this->hero()['gallery'][0]['image'] ?? '');
    }

    /** Sayfanın üst alanının (product-hero bloğu) verisi; blok yoksa boş alanlar. */
    public function hero(): array
    {
        return app(BlockService::class)->firstData($this->blocks, ProductHero::TYPE);
    }

    /** Üst alandaki özet; kart metni ve SEO açıklaması boşsa bunun yerine kullanılır. */
    public function getSummaryAttribute(): string
    {
        return trim((string) $this->hero()['text']);
    }

    /** Ürünün adını içeren hazır mesajla WhatsApp bağlantısı. */
    public function whatsapp(): string
    {
        return Site::whatsapp(__('Merhaba, :urun hakkında detaylı bilgi almak istiyorum.', ['urun' => $this->name()]));
    }

    /** "Benzer ürünler": aynı kategorideki diğer ürünler. */
    public function relatedProducts(int $limit = 3): Collection
    {
        return self::query()->active()->where('language_code', $this->language_code)->where('id', '!=', $this->id)->with('category')
            ->where('product_category_id', $this->product_category_id)->orderBy('order')->limit($limit)->get();
    }
}
