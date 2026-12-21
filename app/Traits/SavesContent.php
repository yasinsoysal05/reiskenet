<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * İçerik modüllerinin (sayfa, ürün, kategori, sektör, blog) ortak kayıt yardımcıları:
 * adres (slug) ve SEO kaydı.
 */
trait SavesContent
{
    use AdminMetaTrait;
    use AdminSlugTrait;

    /**
     * Yeni içerik için slug oluşturur. Adres alanı doluysa o kullanılır, yoksa başlıktan üretilir.
     *
     * @param  string  $slugModel  Pageslug | Productslug | Categoryslug | Workslug | Postslug
     */
    protected function createSlugFor(string $slugModel, Model $item, string $type, ?string $permalink): int
    {
        $slugId = $this->GetSlug($slugModel, $item, $type);
        $permalink = trim((string) $permalink);
        if ($permalink !== '') {
            $categoryId = $slugModel === 'Productslug' ? ($item->category_id ?? null) : null;
            $slugId = $this->updateSlug($slugModel, $type, $slugId, $permalink, $categoryId) ?: $slugId;
        }

        return $slugId;
    }

    /** Mevcut içeriğin adresi değiştiyse günceller. */
    protected function changeSlugFor(string $slugModel, Model $item, string $type, ?int $slugId, ?string $permalink): void
    {
        $permalink = trim((string) $permalink);
        if ($permalink === '' || ! $slugId) {
            return;
        }
        $categoryId = $slugModel === 'Productslug' ? ($item->category_id ?? null) : null;
        $this->updateSlug($slugModel, $type, $slugId, $permalink, $categoryId);
    }

    protected function saveMetaFor(Model $item, Request $request): int
    {
        return $item->exists ? (int) $this->updateMeta($item, $request) : (int) $this->storeMeta($request);
    }

    /** Panelde düzenlenen içerik dili (üst bardaki "İçerik dili" seçici). */
    protected function contentLanguage(): string
    {
        return \App\Support\Locales::admin();
    }

    /** Bir içerik düzenlenirken panelin içerik dili o içeriğin diline geçer (listeler ve üst bar aynı dilde kalır). */
    protected function rememberContentLanguage(Model $item): void
    {
        if (\App\Support\Locales::exists($item->language_code ?? null)) {
            session(['content_locale' => $item->language_code]);
        }
    }
}
