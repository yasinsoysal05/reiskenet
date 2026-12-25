<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategoryVersion;
use App\Traits\SavesContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Blog kategorileri (şu an kullanılmıyor: blog yazıları kategorisizdir, kart etiketi `tag` alanından gelir; bkz. App\Support\PostKind).
 */
class AdminCategoryController extends Controller
{
  use SavesContent;

  public const TYPES = [
    'post_category' => ['Blog kategorileri', 'blog/'],
  ];

  protected function type(Request $request, ?Category $category = null): string
  {
    $type = $category?->type ?? $request->input('type', 'post_category');

    return array_key_exists($type, self::TYPES) ? $type : 'post_category';
  }

  public function index(Request $request)
  {
    $this->authorize('view', Category::class);
    $type = $this->type($request);
    $perPage = match ($request->input('per_page', '7')) {
      'all' => 9999,
      '100' => 100,
      default => 7,
    };

    // Ağaç sırası: her ana kategorinin altında alt kategorileri (girintili). Arama/durum filtresi ağacı korur.
    $search = mb_strtolower(trim((string) $request->input('search')));
    $status = $request->input('status');
    $flat = $this->tree($type, $this->contentLanguage(), ['user', 'meta', 'categoryslug', 'parent'])
      ->filter(fn (Category $c) => ($search === '' || str_contains(mb_strtolower((string) $c->title), $search))
        && (! $status || $c->status === $status))
      ->values();

    $page = max(1, (int) $request->input('page', 1));
    $categories = (new \Illuminate\Pagination\LengthAwarePaginator(
      $flat->forPage($page, $perPage)->values(),
      $flat->count(),
      $perPage,
      $page,
      ['path' => $request->url()]
    ))->withQueryString();

    // Liste satırındaki "Yazı sayısı" sütunu
    $ids = $categories->getCollection()->pluck('id');
    $counts = \App\Models\Post::query()
      ->whereIn('category_id', $ids)
      ->selectRaw('category_id, count(*) as aggregate')
      ->groupBy('category_id')
      ->pluck('aggregate', 'category_id');
    $categories->getCollection()->each(fn ($c) => $c->setAttribute('products_count', (int) ($counts[$c->id] ?? 0)));

    return view('admin.categories.list', ['categories' => $categories, 'type' => $type]);
  }

  public function create(Request $request)
  {
    $this->authorize('create', Category::class);

    $type = $this->type($request);

    return view('admin.categories.create', [
      'type' => $type,
      'parentOptions' => $this->tree($type, $this->contentLanguage()),
    ]);
  }

  public function store(Request $request)
  {
    $this->authorize('create', Category::class);
    $this->validateCategory($request);

    $category = new Category;
    $category->type = $this->type($request);
    $category->language_code = $this->contentLanguage();
    $this->fill($category, $request);
    $category->user_id = auth()->id();
    $category->order = (int) Category::query()->where('type', $category->type)->max('order') + 1;
    $category->meta_id = $this->saveMetaFor($category, $request);
    $category->categoryslug_id = $this->createSlugFor('Categoryslug', $category, $category->type, $request->input('permalink'));
    $category->saveQuietly();
    static::assignToSlug('Categoryslug', $category->categoryslug_id, $category->id);

    return redirect()->route('categories.index', ['type' => $category->type])->with('success', __('admin.CategoryCreated'));
  }

  /** İçerik formundaki "+ Yeni kategori ekle" (AJAX). */
  public function storeAjax(Request $request): JsonResponse
  {
    $this->authorize('create', Category::class);
    $request->validate(['title' => 'required|string|max:255', 'content' => 'nullable|string|max:2000']);

    $category = new Category;
    $category->type = $this->type($request);
    $category->title = $request->input('title');
    $category->content = $request->input('content');
    $category->status = 'active';
    $category->parent_id = null;
    $category->language_code = $this->contentLanguage();
    $category->user_id = auth()->id();
    $category->blocks = [];
    $category->order = (int) Category::query()->where('type', $category->type)->max('order') + 1;
    $category->meta_id = 0;
    $category->categoryslug_id = $this->createSlugFor('Categoryslug', $category, $category->type, null);
    $category->saveQuietly();
    static::assignToSlug('Categoryslug', $category->categoryslug_id, $category->id);

    return response()->json(['id' => $category->id, 'title' => $category->title]);
  }

  public function edit(Request $request, Category $category)
  {
    $this->authorize('update', $category);
    $this->rememberContentLanguage($category);

    // Kaydedince yalnızca kategori listesine (filtre/sayfa korunarak) dönülür.
    $returnUrl = url()->previous();
    if (parse_url($returnUrl, PHP_URL_PATH) !== parse_url(route('categories.index'), PHP_URL_PATH)) {
      $returnUrl = route('categories.index', ['type' => $category->type]);
    }

    // Kendisi ve alt dalları üst kategori olarak seçilemez (döngü olmasın).
    $exclude = $this->descendantIds($category);
    $parentOptions = $this->tree($category->type, $category->language_code)
      ->reject(fn (Category $c) => in_array($c->id, $exclude, true))
      ->values();

    return view('admin.categories.edit', ['category' => $category, 'returnUrl' => $returnUrl, 'parentOptions' => $parentOptions]);
  }

  public function update(Request $request, Category $category)
  {
    $this->authorize('update', $category);
    $this->validateCategory($request);

    $this->fill($category, $request);
    $category->meta_id = $this->saveMetaFor($category, $request);
    $this->changeSlugFor('Categoryslug', $category, $category->type, $category->categoryslug_id, $request->input('permalink'));
    $category->save();

    return redirect($this->returnUrl($request, $category))->with('success', __('admin.CategoryUpdated'));
  }

  public function destroy(Category $category)
  {
    $this->authorize('archive', $category);
    $type = $category->type;

    $inUse = \App\Models\Post::query()->where('category_id', $category->id)->exists();
    if ($inUse) {
      return back()->with('error', 'Bu kategoride içerik var. Önce içerikleri başka bir kategoriye taşıyın.');
    }
    if ($category->childs()->exists()) {
      return back()->with('error', 'Bu kategorinin alt kategorileri var. Önce alt kategorileri başka bir kategoriye taşıyın veya silin.');
    }

    $category->delete();

    return redirect()->route('categories.index', ['type' => $type])->with('success', __('admin.CategoryDeleted'));
  }

  /** Kaydettikten sonra listeye (filtre/sayfa korunarak) dön. */
  protected function returnUrl(Request $request, Category $category): string
  {
    $previous = (string) $request->input('previous');
    $list = route('categories.index');

    return parse_url($previous, PHP_URL_PATH) === parse_url($list, PHP_URL_PATH) ? $previous : route('categories.index', ['type' => $category->type]);
  }

  protected function validateCategory(Request $request): void
  {
    $request->validate([
      'title' => 'required|string|max:255',
      'subtitle' => 'nullable|string|max:255',
      'content' => 'nullable|string|max:2000',
      'status' => 'nullable|in:active,draft',
      'cover_image_id' => 'nullable|integer',
      'permalink' => 'nullable|string|max:255',
      'schema' => 'nullable|string',
      'parent_id' => 'nullable|integer',
    ], [], ['title' => 'Kategori adı', 'subtitle' => 'Üst satır', 'content' => 'Açıklama', 'parent_id' => 'Üst kategori']);
  }

  /**
   * Bir türün ve dilin kategorileri ağaç sırasıyla düz liste olarak; her kayıtta `depth` (0 = ana kategori).
   * Üst kategorisi silinmiş/başka dilde kalmış kayıtlar ana kategori gibi listelenir.
   *
   * @param  list<string>  $with
   */
  protected function tree(string $type, ?string $language, array $with = []): \Illuminate\Support\Collection
  {
    $all = Category::query()
      ->where('type', $type)
      ->where('language_code', $language)
      ->with($with)
      ->orderBy('order')
      ->orderBy('id')
      ->get();

    $ids = $all->pluck('id')->flip();
    $byParent = $all->groupBy(fn (Category $c) => $c->parent_id && isset($ids[$c->parent_id]) ? (int) $c->parent_id : 0);
    $flat = collect();
    $seen = [];
    $walk = function (int $parentId, int $depth) use (&$walk, &$seen, $byParent, $flat) {
      foreach ($byParent->get($parentId, []) as $category) {
        if (isset($seen[$category->id])) {
          continue;
        }
        $seen[$category->id] = true;
        $category->setAttribute('depth', $depth);
        $flat->push($category);
        $walk($category->id, $depth + 1);
      }
    };
    $walk(0, 0);

    return $flat;
  }

  /** @return list<int> Kategorinin kendisi ve tüm alt dallarının id'leri. */
  protected function descendantIds(Category $category): array
  {
    if (! $category->exists) {
      return [];
    }

    $children = Category::query()
      ->where('type', $category->type)
      ->whereNotNull('parent_id')
      ->pluck('parent_id', 'id');

    $ids = [$category->id];
    for ($i = 0; $i < count($ids); $i++) {
      foreach ($children as $childId => $parentId) {
        if ((int) $parentId === $ids[$i] && ! in_array((int) $childId, $ids, true)) {
          $ids[] = (int) $childId;
        }
      }
    }

    return $ids;
  }

  /** Formdaki üst kategori: aynı tür ve dilde olmalı, kendisi ya da kendi alt dalı olamaz. */
  protected function parentFrom(Request $request, Category $category): ?int
  {
    $parentId = (int) $request->input('parent_id');
    if ($parentId <= 0) {
      return null;
    }

    $valid = Category::query()
      ->whereKey($parentId)
      ->where('type', $category->type)
      ->where('language_code', $category->language_code)
      ->exists();

    if (! $valid || in_array($parentId, $this->descendantIds($category), true)) {
      throw \Illuminate\Validation\ValidationException::withMessages([
        'parent_id' => 'Bu kategori üst kategori olarak seçilemez (kendisi ya da kendi alt kategorisi olamaz).',
      ]);
    }

    return $parentId;
  }

  protected function fill(Category $category, Request $request): void
  {
    $category->title = $request->input('title');
    $category->subtitle = $request->input('subtitle');
    $category->content = $request->input('content');
    $category->status = $request->input('status') ?: ($category->status ?: 'active');
    $category->cover_image_id = $request->input('cover_image_id') ?: null;
    $category->schema = $request->input('schema');
    $category->parent_id = $this->parentFrom($request, $category);
    $category->blocks = app(\App\Services\BlockService::class)->sanitizeForModule($request->input('blocks_json', '[]'), 'categories');
  }

  public function createVersion(Request $request, Category $category): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $category);

    try {
      $description = $request->input('description', 'Otomatik yedek');
      
      \Log::info('Creating version for category', [
        'category_id' => $category->id,
        'category_title' => $category->title,
        'blocks' => $category->blocks,
        'description' => $description
      ]);

      $version = $category->createVersion($description);

      \Log::info('Version created successfully', [
        'version_id' => $version->id,
        'version_number' => $version->version_number
      ]);

      return response()->json([
        'success' => true,
        'message' => 'Versiyon başarıyla oluşturuldu',
        'version' => $version
      ]);
    } catch (\Exception $e) {
      \Log::error('Error creating version', [
        'category_id' => $category->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      
      return response()->json([
        'success' => false,
        'message' => 'Versiyon oluşturulurken hata oluştu: ' . $e->getMessage()
      ], 500);
    }
  }

  public function restoreVersion(Request $request, Category $category): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $category);

    try {
      $versionId = $request->input('version_id');
      $version = CategoryVersion::findOrFail($versionId);
      
      if ($version->category_id !== $category->id) {
        return response()->json([
          'success' => false,
          'message' => 'Bu versiyon bu kategoriye ait değil'
        ], 400);
      }

      $category->restoreVersion($version->id);

      return response()->json([
        'success' => true,
        'message' => 'Versiyon başarıyla geri yüklendi'
      ]);
    } catch (\Exception $e) {
      \Log::error('Error restoring version', [
        'category_id' => $category->id,
        'version_id' => $request->input('version_id'),
        'error' => $e->getMessage()
      ]);
      
      return response()->json([
        'success' => false,
        'message' => 'Versiyon geri yüklenirken hata oluştu: ' . $e->getMessage()
      ], 500);
    }
  }

  public function getVersions(Category $category): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $category);

    try {
      $versions = $category->versions()->orderBy('created_at', 'desc')->get();
      
      return response()->json([
        'success' => true,
        'versions' => $versions
      ]);
    } catch (\Exception $e) {
      \Log::error('Error getting versions', [
        'category_id' => $category->id,
        'error' => $e->getMessage()
      ]);
      
      return response()->json([
        'success' => false,
        'message' => 'Versiyonlar alınırken hata oluştu: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Route'lari tanimliydi ama metotlar yoktu: kategori ekraninda versiyon
   * silme/karsilastirma cagrisi BadMethodCallException ile 500 donuyordu.
   * Urun ve yazi controller'larindaki davranisin aynisi.
   */
  public function deleteVersion(Request $request, Category $category): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $category);

    try {
      $version = $category->versions()->find($request->input('version_id'));

      if (!$version) {
        return response()->json(['success' => false, 'error' => 'Versiyon bulunamadı'], 404);
      }

      if ($version->is_active) {
        return response()->json(['success' => false, 'error' => 'Aktif versiyon silinemez'], 400);
      }

      $version->delete();

      return response()->json(['success' => true, 'message' => 'Versiyon başarıyla silindi']);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'error' => 'Versiyon silinirken hata: ' . $e->getMessage(),
      ], 500);
    }
  }

  public function compareVersions(Request $request, Category $category): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $category);

    try {
      $version1 = $category->versions()->find($request->input('version1_id'));
      $version2 = $category->versions()->find($request->input('version2_id'));

      if (!$version1 || !$version2) {
        return response()->json(['success' => false, 'error' => 'Versiyon bulunamadı'], 404);
      }

      return response()->json([
        'success' => true,
        'comparison' => $version1->compareWith($version2),
        'version1' => $version1,
        'version2' => $version2,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'error' => 'Versiyon karşılaştırılırken hata: ' . $e->getMessage(),
      ], 500);
    }
  }
}
