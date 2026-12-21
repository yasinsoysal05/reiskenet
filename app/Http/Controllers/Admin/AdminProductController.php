<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\BlockService;
use App\Support\PageCache;
use App\Traits\SavesContent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Ürünler. Ürün sayfasının üst alanı (galeri, video, özet değerler, rozetler, butonlar) bu formdaki alanlardan,
 * sayfanın geri kalanı (alt menü, genel bakış, teknik tablo, SSS, benzer ürünler, form) blok editöründen gelir.
 * Her dilin ürünleri ayrıdır; dil sürümleri language_connection_id ile bağlanır (düzenleme ekranındaki dil çubuğu).
 */
class AdminProductController extends Controller
{
    use SavesContent;

    public function index(Request $request)
    {
        $this->authorize('view', Product::class);
        $lang = $this->contentLanguage();

        $products = Product::query()
            ->where('language_code', $lang)
            ->when($request->input('search'), fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->when($request->input('category'), fn ($q, $id) => $q->where('product_category_id', $id))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->with(['category', 'user'])
            ->orderBy('product_category_id')->orderBy('order')->orderBy('id')
            ->get();

        return view('admin.products.list', [
            'products' => $products,
            'categories' => ProductCategory::query()->where('language_code', $lang)->orderBy('order')->get(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['status' => 'active', 'show_in_menu' => true, 'product_category_id' => request()->integer('category') ?: null]),
            'categories' => $this->categories(),
            'others' => $this->others(null),
        ]);
    }

    public function store(Request $request, BlockService $blocks)
    {
        $this->authorize('create', Product::class);
        $product = new Product;
        $product->language_code = $this->contentLanguage();
        $product->user_id = auth()->id();
        $product->order = (int) Product::query()->where('language_code', $product->language_code)->max('order') + 1;
        $this->save($request, $product, $blocks);

        return redirect()->route('products.edit', $product)->with('success', 'Ürün oluşturuldu.');
    }

    public function edit(Product $product)
    {
        $this->authorize('update', $product);
        $this->rememberContentLanguage($product);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->categories($product->language_code),
            'others' => $this->others($product),
        ]);
    }

    public function update(Request $request, Product $product, BlockService $blocks)
    {
        $this->authorize('update', $product);
        $this->save($request, $product, $blocks);

        return redirect()->route('products.edit', $product)->with('success', 'Ürün güncellendi.');
    }

    public function destroy(Product $product)
    {
        $this->authorize('archive', $product);
        $product->delete();
        PageCache::flush();

        return redirect()->route('products.index')->with('success', 'Ürün çöp kutusuna taşındı.');
    }

    /** Ürünü aynı dilde taslak olarak kopyalar ("Kopyala"). */
    public function duplicate(Product $product)
    {
        $this->authorize('create', Product::class);
        $copy = $product->replicate(['language_connection_id', 'created_at', 'updated_at', 'deleted_at']);
        $copy->title = $product->title.' (kopya)';
        $copy->slug = $this->uniqueSlug($product->slug.'-kopya', $product->language_code);
        $copy->status = 'draft';
        $copy->user_id = auth()->id();
        $copy->save();

        return redirect()->route('products.edit', $copy)->with('success', 'Ürün taslak olarak kopyalandı.');
    }

    protected function save(Request $request, Product $product, BlockService $blocks): void
    {
        $lang = $product->language_code;
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title')))]);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'short_title' => 'nullable|string|max:120',
            'slug' => ['required', 'string', 'max:190', Rule::unique('products', 'slug')->where('language_code', $lang)->ignore($product->id)],
            'product_category_id' => ['nullable', 'integer', Rule::exists('product_categories', 'id')->where('language_code', $lang)],
            'eyebrow' => 'nullable|string|max:120',
            'summary' => 'nullable|string|max:2000',
            'card_text' => 'nullable|string|max:500',
            'menu_note' => 'nullable|string|max:120',
            'cover_image' => 'nullable|string|max:255',
            'cover_alt' => 'nullable|string|max:255',
            'video_id' => 'nullable|string|max:40',
            'video_image' => 'nullable|string|max:255',
            'video_title' => 'nullable|string|max:255',
            'brochure' => 'nullable|string|max:255',
            'brochure_label' => 'nullable|string|max:120',
            'note' => 'nullable|string|max:1000',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'schema' => 'nullable|string',
            'status' => 'required|in:active,draft',
            'order' => 'nullable|integer|min:0',
            'gallery' => 'nullable|array',
            'specs' => 'nullable|array',
            'badges' => 'nullable|array',
            'related' => 'nullable|array',
            'related.*' => 'integer',
        ], [], [
            'title' => 'Ürün adı', 'slug' => 'Adres (slug)', 'product_category_id' => 'Kategori', 'summary' => 'Özet',
        ]);

        $rows = fn (string $key, array $fields, string $required) => array_values(array_filter(array_map(
            fn ($row) => array_merge(array_fill_keys($fields, ''), array_intersect_key(array_map(fn ($v) => is_string($v) ? trim($v) : (string) $v, (array) $row), array_flip($fields))),
            (array) $request->input($key, [])
        ), fn ($row) => ($row[$required] ?? '') !== ''));

        $product->fill(collect($data)->except(['gallery', 'specs', 'badges', 'related', 'order'])->all());
        $product->video_id = $this->youtubeId((string) ($data['video_id'] ?? ''));
        $product->order = (int) ($data['order'] ?? $product->order ?? 0);
        $product->show_in_menu = $request->boolean('show_in_menu');
        $product->card_photo = $request->boolean('card_photo');
        $product->gallery = array_map(function ($g) {
            $g['photo'] = ! empty($g['photo']);
            $g['width'] = (int) ($g['width'] ?? 0);
            $g['height'] = (int) ($g['height'] ?? 0);

            return $g;
        }, $rows('gallery', ['image', 'alt', 'width', 'height', 'photo'], 'image'));
        $product->specs = $rows('specs', ['label', 'value', 'unit'], 'label');
        $product->badges = $rows('badges', ['icon', 'label'], 'label');
        $product->related = array_values(array_map('intval', (array) ($data['related'] ?? []))) ?: null;
        $product->blocks = $blocks->sanitizeForModule($request->input('blocks_json', '[]'), 'products');
        $product->save();
        PageCache::flush();
    }

    /** "https://youtu.be/ABC", "watch?v=ABC" ya da yalnızca "ABC" → "ABC". */
    protected function youtubeId(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{6,20})~', $value, $m)) {
            return $m[1];
        }

        return preg_replace('/[^A-Za-z0-9_-]/', '', $value);
    }

    protected function uniqueSlug(string $slug, string $lang): string
    {
        $base = $slug;
        for ($i = 2; Product::withTrashed()->where('language_code', $lang)->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    protected function categories(?string $lang = null)
    {
        return ProductCategory::query()->where('language_code', $lang ?? $this->contentLanguage())->orderBy('order')->get();
    }

    protected function others(?Product $product)
    {
        return Product::query()->where('language_code', $product?->language_code ?? $this->contentLanguage())
            ->when($product?->id, fn ($q, $id) => $q->whereKeyNot($id))
            ->orderBy('order')->get(['id', 'title', 'short_title']);
    }
}
