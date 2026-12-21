<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Path extends Model
{
    use HasFactory;

    protected $fillable = [
        'path_type_id',
        'language_code',
        'label',
        'type',
    ];

    /** @var array<string, self|null> (tip|dil) => Path */
    protected static array $lookupMemo = [];

    /**
     * (tip, dil) için yol kaydını istek boyunca bir kez sorgular.
     *
     * link() üreten her model bunu çağırıyor; katalog kartlarında 96 renk dairesi
     * için 112 ayrı sorgu çıkıyordu. Veri istek boyunca sabit olduğu için saklanır.
     */
    public static function lookup(?string $type, ?string $languageCode): ?self
    {
        $key = ((string) $type).'|'.((string) $languageCode);

        if (! array_key_exists($key, static::$lookupMemo)) {
            static::$lookupMemo[$key] = static::query()
                ->where('type', $type)
                ->where('language_code', $languageCode)
                ->first();
        }

        return static::$lookupMemo[$key];
    }

    /** Yol kayıtları kodla değiştirildiğinde istek içi önbellek sıfırlanır. */
    public static function flushMemo(): void
    {
        static::$lookupMemo = [];
    }

    /**
     * Admin permalink alanlari: Latin kucuk harf, Arapca ve diger Unicode harfleri korunur.
     */
    public static function normalizePermalinkLabel(?string $value): string
    {
        $original = trim((string) $value);
        if ($original === '') {
            return '';
        }

        $segment = preg_replace('/[\s\-_]+/u', '-', $original);
        $segment = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $segment);
        $segment = preg_replace('/-+/u', '-', $segment);
        $segment = trim($segment, '-');

        if ($segment === '') {
            $segment = Str::slug($original, '-');
        }

        return mb_strtolower($segment, 'UTF-8');
    }

    public static function forTypeAndLanguage(string $type, string $languageCode): ?self
    {
        return static::where('type', $type)
            ->where('language_code', $languageCode)
            ->first();
    }
}
