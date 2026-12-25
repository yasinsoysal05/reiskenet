<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Services\BlockService;
use App\Support\PageCache;
use App\Traits\SavesContent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Ürün kategorileri (Çatı Kenet Makineleri, Rulo Açıcılar…). Kategori sayfasının tamamı blok editöründen gelir; "Ürün kartları"
 * bloğu kategorinin ürünlerini otomatik listeler. Üst menüdeki ürün paneli ve alt banttaki ürün sütunu kategorilerden oluşur.
 */
class AdminProductCategoryController extends Controller
{
    use SavesContent;

    public function index()
    {
        $this->authorize('view', ProductCategory::class);

        return view('admin.product-categories.list', [
            'categories' => ProductCategory::query()->where('language_code', $this->contentLanguage())
                ->withCount('products')->with('user')->orderBy('order')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', ProductCategory::class);

        return view('admin.product-categories.form', ['category' => new ProductCategory(['status' => 'active'])]);
    }

    public function store(Request $request, BlockService $blocks)
    {
        $this->authorize('create', ProductCategory::class);
        $category = new ProductCategory;
        $category->language_code = $this->contentLanguage();
        $category->user_id = auth()->id();
        $category->order = (int) ProductCategory::query()->where('language_code', $category->language_code)->max('order') + 1;
        $this->save($request, $category, $blocks);

        return redirect()->route('product-categories.edit', $category)->with('success', 'Kategori oluşturuldu.');
    }

    public function edit(ProductCategory $productCategory)
    {
        $this->authorize('update', $productCategory);
        $this->rememberContentLanguage($productCategory);

        return view('admin.product-categories.form', ['category' => $productCategory]);
    }

    public function update(Request $request, ProductCategory $productCategory, BlockService $blocks)
    {
        $this->authorize('update', $productCategory);
        $this->save($request, $productCategory, $blocks);

        return redirect()->route('product-categories.edit', $productCategory)->with('success', 'Kategori güncellendi.');
    }

    public function destroy(ProductCategory $productCategory)
    {
        $this->authorize('archive', $productCategory);
        if ($productCategory->products()->exists()) {
            return back()->with('error', 'Bu kategoride ürün var. Önce ürünleri başka kategoriye taşıyın ya da silin.');
        }
        $productCategory->delete();
        PageCache::flush();

        return redirect()->route('product-categories.index')->with('success', 'Kategori çöp kutusuna taşındı.');
    }

    protected function save(Request $request, ProductCategory $category, BlockService $blocks): void
    {
        $lang = $category->language_code;
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title')))]);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'menu_title' => 'nullable|string|max:160',
            'slug' => ['required', 'string', 'max:190', Rule::unique('product_categories', 'slug')->where('language_code', $lang)->ignore($category->id)],
            'summary' => 'nullable|string|max:1000',
            'cover_image_id' => 'nullable|integer|exists:medias,id',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'schema' => 'nullable|string',
            'status' => 'required|in:active,draft',
            'order' => 'nullable|integer|min:0',
        ], ['slug.unique' => 'Bu adres başka bir kategoride kullanılıyor (çöp kutusundaki kategoriler dahil).'], ['title' => 'Kategori adı', 'slug' => 'Adres (slug)', 'cover_image_id' => 'Kapak görseli']);

        $isNew = ! $category->exists;
        $before = ! $isNew && $category->status === 'active' ? $category->url() : null;
        $category->fill(collect($data)->except('order')->all());
        $category->order = (int) ($data['order'] ?? $category->order ?? 0);
        $category->blocks = $blocks->sanitizeForModule($request->input('blocks_json', '[]'), 'product_categories');
        $category->save();
        if ($before !== null) {
            Redirect::moved($before, $category->url(), true);
        } elseif ($isNew) {
            Redirect::release($category->url());
        }
        PageCache::flush();
    }
}
