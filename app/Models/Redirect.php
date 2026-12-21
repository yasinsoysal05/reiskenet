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

    protected static function booted(): void
    {
        // Yönlendirme haritası önbellekte; her değişiklikte tazelenir.
        $flush = fn () => \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\CheckRedirectUrl::CACHE_KEY);
        static::saved($flush);
        static::deleted($flush);
    }
}
