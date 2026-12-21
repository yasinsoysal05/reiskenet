<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;

class Language extends Model
{
    use HasFactory;

    public static function getLanguageCode()
    {
        if (Session::has('locale')) {
            $language = Session::get('locale');
        } else {
            $language = Config::get('app.locale');
        }
        return $language;
    }

    public static function changeBaseLang($languageCode)
    {
        $language = Language::where('language_code', $languageCode)->first();

        if ($language) {
            $baseLang = Language::where('base', true)->first();
            $baseLang->base = false;
            $baseLang->save();

            $language->base = true;
            $language->save();
        }
    }

    public static function getLanguagePath($languageCode)
    {
        $baseLang = Language::getBaseLanguage();

        if ($baseLang->language_code == $languageCode) {
            $languagePath = '';
        } else {
            $languagePath = $languageCode;
        }

        return $languagePath;
    }

    /** @var self|null|false false = henüz sorulmadı */
    protected static $baseLanguageMemo = false;

    /**
     * Temel dil istek boyunca değişmez. Katalog kartlarında her ürün linki için
     * ayrı ayrı sorgulanıyordu (96 renk dairesi = 128 sorgu); tek sorguya indi.
     */
    public static function getBaseLanguage()
    {
        if (static::$baseLanguageMemo === false) {
            static::$baseLanguageMemo = \Illuminate\Support\Facades\Cache::rememberForever('locales:base:'.\App\Support\PageCache::version(), fn () => Language::where('base', true)->first());
        }

        return static::$baseLanguageMemo;
    }
}
