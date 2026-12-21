<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ürün kategorisi (Çatı Kenet Makineleri, Rulo Açıcılar…). Adres: {dil öneki}/{kategori öneki}/{slug};
 * önek `paths` tablosunda `product_category` tipindedir (tr "urunler", en/de boş → /en/{slug}).
 * Sayfanın gövdesi blok editöründen gelir; ürün kartları "Ürün kartları" bloğuyla otomatik listelenir.
 */
class ProductCategory extends Model
{
    use SoftDeletes;

    public $multiVariable = 'product_categories';

    public $singleVariable = 'product_category';

    protected $guarded = ['id'];

    protected $casts = [
        'blocks' => 'array',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->orderBy('order')->orderBy('id');
    }

    public function activeProducts(): HasMany
    {
        return $this->products()->where('status', 'active');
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

    /** Kategori öneki ("urunler" ya da boş). */
    public static function pathLabel(string $lang): string
    {
        return trim((string) (Path::lookup('product_category', $lang)?->label ?? 'urunler'), '/');
    }

    /** Ön yüz adresi (başında "/" yok): "urunler/cati-kenet-makineleri", "en/standing-seam-profiling-machines". */
    public function link(): string
    {
        $parts = array_filter([Locales::prefix($this->language_code), self::pathLabel($this->language_code), $this->slug], fn ($p) => $p !== '');

        return implode('/', $parts);
    }

    public function url(): string
    {
        return '/'.$this->link();
    }

    /** Menüdeki kısa ad. */
    public function menuTitle(): string
    {
        return $this->menu_title ?: $this->title;
    }
}
