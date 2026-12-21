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
        'primary' => 'Ana menü (hamburger menü; ürünler sayfasına giden öğenin altına kategoriler otomatik eklenir)',
        'footer' => 'Footer — Kurumsal sütunu',
        'legal' => 'Footer — alt satır (KVKK, Çerez Politikası…)',
    ];

    /** Konumlarda izin verilen en büyük seviye (1 = yalnızca ana öğeler, 2 = açılır alt öğeler). */
    public const DEPTH = ['primary' => 1, 'footer' => 1, 'legal' => 1];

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
