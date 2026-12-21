<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * Ürün. Üst bölüm (galeri, video, özet değerler, rozetler, butonlar) alanlardan; sayfanın geri kalanı
 * (genel bakış, donanımlar, teknik tablo, SSS…) blok editöründen gelir.
 *
 * Adres: {dil öneki}/{ürün öneki}/{slug}; önek `paths` tablosunda `product` tipindedir ve "{category}"
 * yer tutucusu kategorinin adresiyle değişir (tr "urunler/{category}" → /urunler/cati-kenet-makineleri/r-pro-25…;
 * en "product" → /en/product/r-pro-25…).
 *
 * gallery: [{image, alt, width, height}] · specs: [{label, value, unit}] · badges: [{icon, label}] · related: [ürün id]
 */
class Product extends Model
{
    use SoftDeletes;

    public $multiVariable = 'products';

    public $singleVariable = 'product';

    protected $guarded = ['id'];

    protected $casts = [
        'blocks' => 'array',
        'gallery' => 'array',
        'specs' => 'array',
        'badges' => 'array',
        'related' => 'array',
        'show_in_menu' => 'boolean',
        'card_photo' => 'boolean',
    ];

    /** Rozet ikonları (tasarımdaki SVG sembolleri). */
    public const BADGE_ICONS = [
        'ce' => 'CE', 'badge' => 'Garanti / rozet', 'globe' => 'Dünya / AB', 'check' => 'Onay', 'truck' => 'Teslimat',
        'gauge' => 'Hız / gösterge', 'gear' => 'Dişli', 'wrench' => 'Servis', 'hand' => 'El aleti', 'value' => 'Değer', 'clock' => 'Süre',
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
        $cover = $this->cover_image ?: ($this->gallery[0]['image'] ?? '');

        return \App\Support\Site::media($cover);
    }

    /** "Benzer ürünler": elle seçilenler, yoksa aynı kategorideki diğer ürünler. */
    public function relatedProducts(int $limit = 3): Collection
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->related)));
        $query = self::query()->active()->where('language_code', $this->language_code)->where('id', '!=', $this->id)->with('category');
        if ($ids) {
            return $query->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids, true))->values()->take($limit);
        }

        return $query->where('product_category_id', $this->product_category_id)->orderBy('order')->limit($limit)->get();
    }
}
