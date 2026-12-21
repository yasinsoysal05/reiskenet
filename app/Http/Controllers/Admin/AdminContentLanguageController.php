<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\LanguageVersions;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Panelde düzenlenen içerik dili (üst bardaki seçici) ve içeriklerin diğer dildeki sürümleri.
 */
class AdminContentLanguageController extends Controller
{
    /** Tür => [yönetim rotası öneki, model sınıfı] */
    protected const TYPES = [
        'page' => 'pages',
        'category' => 'categories',
        'post' => 'posts',
        'product' => 'products',
        'product_category' => 'product-categories',
    ];

    /**
     * İçerik dilini değiştirir. Bir içeriğin düzenleme ekranındayken o içeriğin seçilen dildeki
     * sürümüne, sürümü yoksa ilgili listeye gider.
     */
    public function switch(Request $request, string $code)
    {
        abort_unless(Locales::exists($code), 404);
        $request->session()->put('content_locale', $code);

        $previous = (string) parse_url(url()->previous(), PHP_URL_PATH);
        if (preg_match('#^/admin/(pages|categories|posts|products|product-categories)/(\d+)/edit$#', $previous, $m)) {
            $type = array_search($m[1], self::TYPES, true);
            $item = Locales::modelFor($type)::query()->find((int) $m[2]);
            if ($item && $item->language_code !== $code) {
                $version = Locales::versions($item)->get($code);
                if ($version) {
                    return redirect()->route($m[1].'.edit', $version->id);
                }

                return redirect()->route($m[1].'.index', $item instanceof Category ? ['type' => $item->type] : [])
                    ->with('warning', '"'.$item->title.'" içeriğinin '.Locales::adminName($code).' sürümü yok; düzenleme ekranındaki dil çubuğundan oluşturabilirsiniz.');
            }
        }

        return redirect()->to(url()->previous() ?: route('admin'));
    }

    /** "İngilizce sürümünü oluştur": içeriği hedef dilde taslak olarak kopyalar ve kopyanın düzenleme ekranını açar. */
    public function store(Request $request, string $type, int $id, string $lang, LanguageVersions $versions)
    {
        $class = Locales::modelFor($type);
        abort_unless($class && isset(self::TYPES[$type]) && Locales::exists($lang), 404);

        /** @var Model $source */
        $source = $class::query()->findOrFail($id);
        $this->authorize('update', $source);
        $this->authorize('create', $class);

        $existed = Locales::versions($source)->has($lang);
        $copy = $versions->create($source, $lang);
        $request->session()->put('content_locale', $lang);

        $message = $existed
            ? Locales::adminName($lang).' sürümü zaten vardı; o açıldı.'
            : Locales::adminName($lang).' taslak oluşturuldu. Metinler Türkçe olarak kopyalandı: başlığı, adresi, içerik bölümlerini ve SEO alanlarını çevirip "Yayınla" ile yayına alın.';
        if ($versions->created !== []) {
            $message .= ' Bağlı içeriklerin de '.Locales::adminName($lang).' taslağı açıldı: '
                .collect($versions->created)->map(fn (Model $item) => '"'.$item->title.'"')->implode(', ').'.';
        }

        return redirect()->route(self::TYPES[$type].'.edit', $copy->id)->with('success', $message);
    }
}
