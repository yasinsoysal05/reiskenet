<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\AdminMediaTrait;

class Media extends Model
{
    use HasFactory;
    use AdminMediaTrait;
    public $multiVariable = 'medias';
    public $singleVariable = 'media';

    protected $table = 'medias';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** @var array<int, string> İstek içi id => image yolu hafızası. */
    protected static array $imageUrlMemo = [];

    /**
     * Birden çok medya yolunu tek sorguda hafızaya alır.
     *
     * Katalog kartlarındaki renk daireleri her ürün için ayrı ayrı getImageUrl()
     * çağırıyordu; 96 daire = 96 sorgu demekti. Liste render edilmeden önce
     * buradan toplu yüklenirse tek sorguya iner.
     *
     * @param  iterable<int|string>  $ids
     */
    public static function preloadImageUrls(iterable $ids): void
    {
        $missing = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0 && ! array_key_exists($id, static::$imageUrlMemo)) {
                $missing[$id] = true;
            }
        }

        if ($missing === []) {
            return;
        }

        $found = static::query()->whereIn('id', array_keys($missing))->pluck('image', 'id');
        foreach (array_keys($missing) as $id) {
            static::$imageUrlMemo[$id] = (string) ($found[$id] ?? '');
        }
    }

    public static function getImageUrl($id)
    {
        $key = (int) $id;
        if (array_key_exists($key, static::$imageUrlMemo)) {
            return static::$imageUrlMemo[$key];
        }

        $media = Media::find($id);

        return static::$imageUrlMemo[$key] = $media ? $media->image : '';
    }
}
