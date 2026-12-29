<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class Menu extends Model
{
    use HasFactory;
    public $singleVariable = 'menu';

    /** Menü konumları: anahtar => panel etiketi. */
    public const LOCATIONS = [
        'primary' => 'Ana menü (hamburger menü; ürünler sayfasına giden öğenin altında mega menüdeki kategoriler çıkar, diğerlerine alt öğe eklenebilir)',
        'mega' => 'Mega menü (görselli ürün paneli)',
    ];

    /** Footer'ın eski menüleri: panelde Ayarlar › Footer'dan düzenlenir; kaydedilmemiş footer'ın varsayılan bağlantılarıdır (FooterLayout). */
    public const FOOTER_LOCATIONS = ['footer', 'legal'];

    /** Konumlarda izin verilen en büyük seviye (1 = yalnızca ana öğeler, 2 = açılır alt öğeler). */
    public const DEPTH = ['primary' => 2, 'mega' => 2];

    /** Bir kayda bağlı öğe tipleri: ad, adres ve görsel `item_id` kaydından gelir (diğer öğeler `link`). */
    public const ITEM_TYPES = ['product' => Product::class, 'product_category' => ProductCategory::class];

    protected $casts = ['auto_children' => 'boolean'];

    public function isItem(): bool
    {
        return isset(self::ITEM_TYPES[$this->type]);
    }

    /**
     * Bağlı ürünleri / kategorileri toplu sorguyla `item` ilişkisine koyar (kayıt yoksa null).
     *
     * @param  \Illuminate\Support\Collection<int, Menu>  $menus
     */
    public static function loadItems(\Illuminate\Support\Collection $menus, bool $withTrashed = false): void
    {
        foreach (self::ITEM_TYPES as $type => $model) {
            $rows = $menus->where('type', $type);
            if ($rows->isEmpty()) {
                continue;
            }
            $items = $model::query()->whereIn('id', $rows->pluck('item_id')->unique())
                ->when($withTrashed, fn ($q) => $q->withTrashed())
                ->when($type === 'product', fn ($q) => $q->with('category'))
                ->get()->keyBy('id');
            $rows->each(fn (Menu $menu) => $menu->setRelation('item', $items->get($menu->item_id)));
        }
    }

    /** Öğenin görünen adı: menüye özel başlık, yoksa bağlı kaydın adı. */
    public function label(): string
    {
        if ((string) $this->title !== '' || ! $this->isItem() || ! $this->item) {
            return (string) $this->title;
        }

        return $this->type === 'product' ? $this->item->name() : $this->item->menuTitle();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function page()
    {
        return $this->belongsTo(Page::class, 'page', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('position');
    }

    public function route()
    {
        return $this->belongsTo(Route::class, 'route_id');
    }

    public static function getMenuTitle($parent)
    {
        $menu = Menu::where('id', '=', $parent)->first();

        return $menu['title'];
    }

    public function link()
    {
        $link = $this->url;

        if ($this->type === 'link') {
            return $link;
        }

        $language_code = Session::get('appLocale');
        $base_lang = Language::getBaseLanguage();

        if ($base_lang->language_code != $language_code) {
            $path = ltrim((string) $link, '/');
            // menus.url is often saved from Page::link() / Service::link(), which already includes "en/…".
            if (!Str::startsWith($path, \App\Support\Locales::prefix($language_code) . '/')) {
                $link = \App\Support\Locales::prefix($language_code) . '/' . $path;
            } else {
                $link = $path;
            }
        }

        return $link;
    }
}
