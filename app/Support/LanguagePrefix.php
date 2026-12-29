<?php

namespace App\Support;

use App\Http\Middleware\CheckRedirectUrl;
use App\Models\Footer;
use App\Models\Language;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Models\Setting;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Bir dilin adres öneki değişince (ör. /ger → /de) yapılması gerekenler. İçeriğin kendi adresi önekten üretilir; kayıtlı adresler burada çevrilir:
 *  - eski önekin altındaki her adres yenisine 301 ile yönlenir (`/ger/*` → `/de/*`),
 *  - hedefi eski önekte olan yönlendirmeler doğrudan yeni öneke çevrilir (zincir olmasın),
 *  - menü, blok, footer ve ayarlardaki bağlantılar yeni öneke çevrilir.
 * Tekrar çalıştırılabilir.
 */
final class LanguagePrefix
{
    /** Almanca tasarımda ve eski sitede /ger altındaydı, yeni sitede /de (seed ve migration). Panelden başka önek verilmişse o korunur. */
    public static function german(): void
    {
        $language = Language::query()->where('language_code', 'de')->first();
        if (! $language || $language->base) {
            return;
        }
        if ($language->prefix === 'ger') {
            $language->forceFill(['prefix' => 'de'])->save();
        }
        self::change('ger', (string) $language->prefix);
        self::withoutGermanSuffix();
    }

    /** Eski sitede Almanca ürün adresleri "-ger" ile bitiyordu; dili zaten önek belirtir (/de/product/abwickelhaspel-ger → /de/product/abwickelhaspel). */
    private static function withoutGermanSuffix(): void
    {
        DB::transaction(function () {
            $products = Product::withTrashed()->where('language_code', 'de');
            foreach ((clone $products)->where('slug', 'like', '%-ger')->get() as $product) {
                $slug = substr($product->slug, 0, -4);
                if ((clone $products)->where('slug', $slug)->exists()) {
                    continue; // o adreste panelden açılmış başka ürün var
                }
                $old = $product->url();
                $product->forceFill(['slug' => $slug])->saveQuietly();
                Redirect::moved($old, $product->url());
                self::links($old, $product->url());
            }
        });

        SiteNavigation::flush();
        Locales::flush();
    }

    public static function change(string $old, string $new): void
    {
        $old = '/'.trim($old, '/');
        $new = '/'.trim($new, '/');
        if ($old === '/' || $new === '/' || $old === $new) {
            return;
        }

        DB::transaction(function () use ($old, $new) {
            self::redirects($old, $new);
            self::links($old, $new);
        });

        Cache::forget(CheckRedirectUrl::CACHE_KEY);
        SiteNavigation::flush();
        Locales::flush();
    }

    private static function redirects(string $old, string $new): void
    {
        // Yeni önek artık gerçek adres: kökünü ya da tamamını başka yere gönderen kayıt kalırsa dil hiç açılmazdı.
        Redirect::query()->whereIn('url', [$old, $old.'/*', $new, $new.'/*'])->delete();
        foreach (Redirect::query()->where('redirect_url', 'like', $old.'%')->get() as $redirect) {
            $target = PermalinkPrefix::replaceUrl($redirect->redirect_url, $old, $new);
            if ($target === $redirect->url) {
                $redirect->delete(); // kendine yönlenirdi
            } elseif ($target !== $redirect->redirect_url) {
                $redirect->forceFill(['redirect_url' => $target])->save();
            }
        }
        Redirect::query()->create(['url' => $old, 'redirect_url' => $new]);
        Redirect::query()->create(['url' => $old.'/*', 'redirect_url' => $new.'/*']);
    }

    private static function links(string $old, string $new): void
    {
        foreach ([Menu::class => 'url', Setting::class => 'option_value'] as $model => $column) {
            foreach ($model::query()->where($column, 'like', $old.'%')->get() as $item) {
                $item->forceFill([$column => PermalinkPrefix::replaceUrl((string) $item->{$column}, $old, $new)])->saveQuietly();
            }
        }
        // Çöp kutusundakiler de çevrilir: geri alınınca bağlantıları doğru olsun.
        foreach ([Page::class, Post::class, Product::class, ProductCategory::class, Footer::class] as $model) {
            $items = $model::query()->withoutGlobalScope(SoftDeletingScope::class)->where('blocks', 'like', '%'.basename($old).'%')->get();
            foreach ($items as $item) {
                $blocks = PermalinkPrefix::replaceUrl((array) $item->blocks, $old, $new);
                if ($blocks !== (array) $item->blocks) {
                    $item->forceFill(['blocks' => $blocks])->saveQuietly();
                }
            }
        }
    }
}
