<?php

namespace App\Support;

use App\Http\Middleware\CheckRedirectUrl;
use App\Models\Footer;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Pageslug;
use App\Models\Path;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Bir modülün adres önekini (ör. blog → yazilar) değiştirir. Liste sayfası, içerikler ve kategoriler aynı öneki paylaşmak
 * zorunda olduğundan hepsi birlikte güncellenir (Ayarlar › Kalıcı Bağlantılar da bunu kullanır). Yalnızca yol kaydını değiştirmek eski
 * adresleri kırardı; bu yüzden ayrıca:
 *  - eski önekin altındaki tüm adresler yeni öneke 301 ile yönlenir (`/eski/*` → `/yeni/*`; yazı sayısından bağımsız, yeni yazılar da kapsanır),
 *  - hedefi eski önekte olan yönlendirmeler doğrudan yeni öneke çevrilir (zincir olmasın),
 *  - yeni önekin altında duran ve eski öneke giden satırlar silinir (eski sitenin adresi artık gerçek adres; aksi halde döngü olurdu),
 *  - menülerdeki, sayfa / yazı / ürün / kategori bloklarındaki ve footer'daki bağlantılar yeni öneke çevrilir.
 * Tekrar çalıştırılabilir (önek zaten yeniyse bir şey yapmaz).
 */
final class PermalinkPrefix
{
    /** @param  list<string>  $types  liste sayfası tipi önce gelir (ör. ['post_list', 'post', 'post_category']) */
    public static function change(string $lang, array $types, string $new): array
    {
        $new = trim($new, '/');
        $old = (string) Path::query()->where('language_code', $lang)->where('type', $types[0])->value('label');
        if ($old === '' || $new === '' || $old === $new) {
            return ['degisti' => false];
        }
        $listSlugIds = Page::query()->where('language_code', $lang)->where('type', $types[0])->pluck('pageslug_id');
        if (Pageslug::query()->where('url', $new)->where('lang', $lang)->whereNotIn('id', $listSlugIds)->exists()) {
            throw new \RuntimeException("Bu adres başka bir sayfa tarafından kullanılıyor: {$new}");
        }

        // Yarıda kalan bir değişiklik adresleri kırar: hepsi ya uygulanır ya da geri alınır.
        return DB::transaction(fn () => self::apply($lang, $types, $old, $new));
    }

    /** @param  list<string>  $types */
    private static function apply(string $lang, array $types, string $old, string $new): array
    {
        // 1) Yol kayıtları ve liste sayfasının adresi
        Path::query()->where('language_code', $lang)->whereIn('type', $types)->update(['label' => $new]);
        Path::flushMemo();
        foreach (Page::query()->where('language_code', $lang)->where('type', $types[0])->with('pageslug')->get() as $page) {
            if ($page->pageslug) {
                $page->pageslug->url = $new;
                $page->pageslug->save();
            }
        }

        $prefix = rtrim(Locales::home($lang), '/'); // "", "/en", "/ger"
        $oldPath = $prefix.'/'.$old;
        $newPath = $prefix.'/'.$new;

        // 2) Yönlendirme tablosu
        $loops = Redirect::query()
            ->where(fn ($q) => $q->where('url', $newPath)->orWhere('url', 'like', $newPath.'/%'))
            ->where(fn ($q) => $q->where('redirect_url', $oldPath)->orWhere('redirect_url', 'like', $oldPath.'/%'))
            ->delete();
        $flattened = Redirect::query()->where('redirect_url', $oldPath)->update(['redirect_url' => $newPath])
            + DB::update('UPDATE redirects SET redirect_url = CONCAT(?, SUBSTRING(redirect_url, ?)) WHERE redirect_url LIKE ?', [$newPath, strlen($oldPath) + 1, $oldPath.'/%']);
        Redirect::query()->whereIn('url', [$oldPath, $oldPath.'/*'])->delete();
        Redirect::query()->create(['url' => $oldPath, 'redirect_url' => $newPath]);
        Redirect::query()->create(['url' => $oldPath.'/*', 'redirect_url' => $newPath.'/*']);
        Cache::forget(CheckRedirectUrl::CACHE_KEY);

        // 3) Bağlantılar
        $links = 0;
        Menu::query()->where(fn ($q) => $q->where('url', $oldPath)->orWhere('url', 'like', $oldPath.'/%'))->get()->each(function (Menu $menu) use ($oldPath, $newPath, &$links) {
            $menu->forceFill(['url' => self::replaceUrl((string) $menu->url, $oldPath, $newPath)])->saveQuietly();
            $links++;
        });
        foreach ([Page::class, Post::class, Product::class, ProductCategory::class, Footer::class] as $model) {
            $model::query()->where('blocks', 'like', '%'.$old.'%')->get()->each(function ($item) use ($oldPath, $newPath, &$links) {
                $blocks = self::replaceUrl((array) $item->blocks, $oldPath, $newPath);
                if ($blocks !== (array) $item->blocks) {
                    $item->forceFill(['blocks' => $blocks])->saveQuietly();
                    $links++;
                }
            });
        }

        SiteNavigation::flush();
        Locales::flush();

        return ['degisti' => true, 'eski' => $old, 'yeni' => $new, 'dongu-silinen' => $loops, 'yonlendirme-duzeltilen' => $flattened, 'baglanti' => $links];
    }

    /**
     * Eski önekin altındaki bağlantıları yeni öneke çevirir: değerin kendisi adresse ("/blog/yazi", "/blog#son") ya da
     * metnin içindeki href'lerde. "/blogger" gibi yalnızca öyle başlayan adreslere dokunmaz. Dizilerde bütün değerlere uygulanır.
     */
    private static function replaceUrl(mixed $value, string $old, string $new): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => self::replaceUrl($item, $old, $new), $value);
        }
        if (! is_string($value)) {
            return $value;
        }

        return preg_replace_callback('~(^|\bhref=["\'])'.preg_quote($old, '~').'(?=$|[/?#"\'])~u', fn ($m) => $m[1].$new, $value) ?? $value;
    }
}
