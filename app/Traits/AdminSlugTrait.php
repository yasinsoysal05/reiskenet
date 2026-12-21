<?php

namespace App\Traits;

use Illuminate\Support\Str;

use App\Models\Language;
use App\Models\Path;
use App\Models\Pageslug;
use App\Models\Categoryslug;


trait AdminSlugTrait
{
    /**
     * Başlık ya da elle girilen adresten URL parçası üretir.
     * Site yalnızca Türkçe: Türkçe harfler ASCII karşılığına çevrilir
     * ("Gıda & İçecek Ürünleri" → "gida-icecek-urunleri").
     */
    private function makeSlugValue(?string $value): string
    {
        $original = trim((string) $value);
        if ($original === '') {
            return '';
        }

        $value = strtr($original, [
            'ı' => 'i', 'İ' => 'i', 'ş' => 's', 'Ş' => 's', 'ğ' => 'g', 'Ğ' => 'g',
            'ü' => 'u', 'Ü' => 'u', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c',
        ]);

        return Str::slug($value, '-');
    }

    /**
     * Bir tip+dil için kullanılmakta olan slug url'lerini döner. Ürünlerde (Productslug)
     * benzersizlik tüm katalog yerine ürünün kategorisiyle sınırlandırılır — böylece
     * farklı serilerdeki aynı renk kodu (ör. iki ayrı seride "22") gereksiz yere
     * "-1", "-2" son eki almaz; aynı kategori içindeki gerçek çakışmalar yine engellenir.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function existingSlugUrls(string $modal_name, string $type, string $lang, ?int $categoryId, ?int $excludeId = null): \Illuminate\Support\Collection
    {
        $query = $modal_name::where('type', '=', $type)
            ->where('lang', $lang);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if ($categoryId) {
            $query->whereIn('id', function ($sub) use ($categoryId, $lang) {
                $sub->select('productslug_id')
                    ->from('products')
                    ->where('category_id', $categoryId)
                    ->where('language_code', $lang)
                    ->whereNotNull('productslug_id')
                    ->whereNull('deleted_at');
            });
        }

        return $query->pluck('url');
    }

    // Get Page Slug
    private function GetSlug($modal, $page, $type, $languageCode = null)
    {
        if (!$languageCode) {
            $languageCode = Language::getLanguageCode();
        }

        $modal_name =  "App\Models\\" . $modal;
        $lang = $page->language_code ?? $languageCode ?? Language::getLanguageCode();
        $SlugTypeId = Path::where('type', '=', $type)
            ->where('language_code', $lang)
            ->first()
            ?? Path::where('type', '=', $type)->first();
        if (!$SlugTypeId) {
            throw new \Exception("No path configured for type: {$type}");
        }
        $slug = $this->makeSlugValue($page->title);
        if ($slug === '') {
            $slug = 'item';
        }
        $categoryId = ($modal === 'Productslug') ? ($page->category_id ?? null) : null;
        $allSlugsFromType = $this->existingSlugUrls($modal_name, $type, $lang, $categoryId);


        if (!$allSlugsFromType->contains($slug)) {
            $item_slug = new $modal_name;
            $item_slug->slug_id = $SlugTypeId->path_type_id;;
            $item_slug->url = $slug;
            $item_slug->type = $type;

            $item_slug->lang = $lang;
            $item_slug->save();
            return ($item_slug->id);
        } else {
            for ($i = 1; $i <= 100; $i++) {
                $newslug = $slug . '-' . $i;
                if (!$allSlugsFromType->contains($newslug)) {

                    $item_slug = new $modal_name;
                    $item_slug->slug_id = $SlugTypeId->path_type_id;;
                    $item_slug->type = $type;
                    $item_slug->url = $newslug;
                    $item_slug->lang = $page->language_code ?? $languageCode;
                    $item_slug->save();

                    return ($item_slug->id);
                }
            }
            throw new \Exception('Can not create a unique slug');
        }
    }

    public static function assignToSlug($modal, $routeId, $itemId)
    {
        $modal_name =  "App\Models\\" . $modal;
        $route = $modal_name::find($routeId);
        $route->item_id = $itemId;
        $route->save();
    }

    private function updateSlug($modal, $type,  $routeId, $slug, $categoryId = null)
    {
        $modal_name =  "App\Models\\" . $modal;
        $route = $modal_name::find($routeId);
        $lang = $route->lang ?? Language::getLanguageCode();
        $newslug = $this->makeSlugValue($slug);
        if ($newslug === '') {
            $newslug = 'item';
        }

        // Short-circuit: slug hasn't actually changed, nothing to do.
        if ($route->url === $newslug) {
            return $route->id;
        }

        $categoryId = ($modal === 'Productslug') ? $categoryId : null;
        // Exclude current slug record so its own URL is not treated as a duplicate.
        $allSlugsFromType = $this->existingSlugUrls($modal_name, $type, $lang, $categoryId, (int) $routeId);
        if (!$allSlugsFromType->contains($newslug)) {
            $route->url = $newslug;
            $route->save();
        } else {
            for ($i = 1; $i <= 100; $i++) {
                $newslug_v2 = $newslug . '-' . $i;
                if (!$allSlugsFromType->contains($newslug_v2)) {
                    $route->url = $newslug_v2;
                    $route->save();
                    return ($route->id);
                }
            }
        }
        return $route->id;
    }
}
