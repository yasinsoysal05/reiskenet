<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Page;
use App\Models\Path;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Models\Setting;
use App\Support\LanguagePrefix;
use App\Support\Locales;
use App\Support\PageCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Site dilleri (Ayarlar › Diller). Temel dil adreslerde öneksizdir; diğer diller kendi önekleriyle yayınlanır (/en, /de).
 * Yeni dil eklendiğinde adres önekleri (paths: blog, ürün, kategori) temel olmayan ilk dilden kopyalanır; içerikler her
 * sayfanın / ürünün düzenleme ekranındaki "… sürümünü oluştur" ile, arayüz metinleri Dil Metinleri ekranından çevrilir.
 */
class AdminLanguageController extends Controller
{
    public function index()
    {
        $this->authorize('update', Setting::class);

        $languages = Language::query()->orderByDesc('base')->orderBy('order')->orderBy('id')->get();
        $counts = Page::query()->selectRaw('language_code, count(*) as n')->groupBy('language_code')->pluck('n', 'language_code');

        return view('admin.languages.list', ['languages' => $languages, 'pageCounts' => $counts]);
    }

    public function create()
    {
        $this->authorize('update', Setting::class);

        return view('admin.languages.form', ['language' => (new Language)->forceFill(['is_active' => true, 'order' => (int) Language::max('order') + 1])]);
    }

    public function store(Request $request)
    {
        $this->authorize('update', Setting::class);
        $data = $this->validated($request, null);

        DB::transaction(function () use ($data) {
            $language = new Language;
            $language->forceFill($data + ['base' => false])->save();
            Redirect::release('/'.$language->prefix); // önek daha önce başka dilin eski öneki olabilir

            // Adres önekleri: temel olmayan ilk dilin (yoksa temel dilin) önekleri kopyalanır; panelden değiştirilebilir.
            $source = Language::query()->where('base', false)->where('id', '!=', $language->id)->orderBy('order')->value('language_code')
                ?? Locales::base();
            foreach (Path::query()->where('language_code', $source)->get() as $path) {
                Path::query()->firstOrCreate(['type' => $path->type, 'language_code' => $language->language_code], [
                    'label' => $path->label,
                    'path_type_id' => $path->path_type_id,
                ]);
            }
        });
        $this->flush();

        return redirect()->route('languages.index')->with('success', 'Dil eklendi. İçerikleri sayfaların ve ürünlerin düzenleme ekranındaki dil çubuğundan, arayüz metinlerini Dil Metinleri ekranından çevirebilirsiniz.');
    }

    public function edit(Language $language)
    {
        $this->authorize('update', Setting::class);

        return view('admin.languages.form', ['language' => $language]);
    }

    public function update(Request $request, Language $language)
    {
        $this->authorize('update', Setting::class);
        $data = $this->validated($request, $language);
        unset($data['language_code']); // dil kodu içeriklere bağlıdır, değiştirilemez

        if ($language->base && empty($data['is_active'])) {
            return back()->withInput()->with('error', 'Temel dil kapatılamaz.');
        }
        $oldPrefix = (string) $language->prefix;
        $language->forceFill($data)->save();

        if ($request->boolean('make_base') && ! $language->base) {
            DB::transaction(function () use ($language) {
                Language::query()->where('base', true)->update(['base' => false]);
                $language->forceFill(['base' => true, 'is_active' => true])->save();
            });
        }
        if (! $language->base) {
            LanguagePrefix::change($oldPrefix, (string) $language->prefix);
        }
        $this->flush();

        return redirect()->route('languages.index')->with('success', 'Dil güncellendi.');
    }

    public function destroy(Language $language)
    {
        $this->authorize('update', Setting::class);
        if ($language->base) {
            return back()->with('error', 'Temel dil silinemez.');
        }
        $hasContent = collect([Page::class, Post::class, Product::class, ProductCategory::class])
            ->contains(fn (string $model) => $model::query()->where('language_code', $language->language_code)->exists());
        if ($hasContent) {
            return back()->with('error', 'Bu dilde içerik (sayfa, ürün ya da yazı) var. Dili silmek yerine "Kapalı" yapın ya da önce o dildeki içerikleri silin.');
        }
        Path::query()->where('language_code', $language->language_code)->delete();
        $language->delete();
        $this->flush();

        return redirect()->route('languages.index')->with('success', 'Dil silindi.');
    }

    protected function validated(Request $request, ?Language $language): array
    {
        $data = $request->validate([
            'language_code' => [$language ? 'nullable' : 'required', 'regex:/^[a-z]{2}$/', Rule::unique('languages', 'language_code')->ignore($language?->id)],
            'title' => 'required|string|max:60',
            'prefix' => ['required', 'regex:/^[a-z0-9-]{2,10}$/', Rule::unique('languages', 'prefix')->ignore($language?->id)],
            'locale' => ['nullable', 'regex:/^[a-z]{2}_[A-Z]{2}$/'],
            'flag' => 'nullable|string|max:10',
            'order' => 'nullable|integer|min:0',
        ], [
            'language_code.regex' => 'Dil kodu iki küçük harf olmalı (ISO 639-1: fr, ru, ar…).',
            'prefix.regex' => 'Adres öneki küçük harf, rakam ve tire olabilir (2-10 karakter).',
            'locale.regex' => 'Yerel ad "fr_FR" biçiminde olmalı.',
        ], ['language_code' => 'Dil kodu', 'title' => 'Dil adı', 'prefix' => 'Adres öneki', 'locale' => 'Yerel ad']);

        $data['is_active'] = $request->boolean('is_active');
        $data['order'] = (int) ($data['order'] ?? 0);
        $data['locale'] = ($data['locale'] ?? '') ?: (($data['language_code'] ?? $language?->language_code).'_'.strtoupper((string) ($data['language_code'] ?? $language?->language_code)));
        if (! $language) {
            $data['flag'] = ($data['flag'] ?? '') ?: $data['language_code'];
        }

        return array_filter($data, fn ($v) => $v !== null);
    }

    protected function flush(): void
    {
        Path::flushMemo();
        PageCache::flush();
        Locales::flush();
    }
}
