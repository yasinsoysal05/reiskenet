<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    use HasFactory;

    protected $fillable = [
        'url',
        'redirect_url',
    ];

    /**
     * İçeriğin adresi değişti: eski adres yenisine 301 ile gider. Eski adrese giden kayıtlar doğrudan yenisine çevrilir (zincir olmaz),
     * yeni adresten başka yere giden kayıt silinir (döngü olmaz). $children: altındaki adresler de taşınır (kategori → ürünleri).
     */
    public static function moved(string $old, string $new, bool $children = false): void
    {
        if ($old === $new) {
            return;
        }
        static::query()->whereIn('url', $children ? [$new, $new.'/*'] : [$new])->delete();
        static::query()->where('redirect_url', $old)->update(['redirect_url' => $new]);
        static::query()->updateOrCreate(['url' => $old], ['redirect_url' => $new]);
        if ($children) {
            static::query()->updateOrCreate(['url' => $old.'/*'], ['redirect_url' => $new.'/*']);
        }
    }

    /** Yeni açılan içeriğin adresini boşaltır: o adreste eski bir yönlendirme kalırsa içerik hiç görünmezdi. */
    public static function release(string $url): void
    {
        static::query()->whereIn('url', [$url, $url.'/*'])->get()->each->delete();
    }

    protected static function booted(): void
    {
        // Yönlendirme haritası önbellekte; her değişiklikte tazelenir.
        $flush = fn () => \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\CheckRedirectUrl::CACHE_KEY);
        static::saved($flush);
        static::deleted($flush);
    }
}
