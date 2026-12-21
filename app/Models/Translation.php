<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Panelden düzenlenen arayüz metni. key = şablondaki __('Türkçe metin') anahtarı, value = o dildeki karşılığı.
 * Bkz. App\Support\DatabaseTranslationLoader.
 */
class Translation extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        $flush = fn () => \App\Support\DatabaseTranslationLoader::flush();
        static::saved($flush);
        static::deleted($flush);
    }
}
