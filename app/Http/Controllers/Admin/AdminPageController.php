<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Redirect;
use App\Services\BlockService;
use App\Support\Locales;
use App\Traits\SavesContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Sayfalar. Ana sayfa, ürünler, blog listesi, 404 ve standart sayfalar
 * blok editörüyle düzenlenir.
 */
class AdminPageController extends Controller
{
  use SavesContent;

  /** Sayfa şablonları: tip => [ad, açıklama] */
  public const TYPES = [
    'home' => ['Ana sayfa', 'Sitenin açılış sayfası (adres: /).'],
    'standard' => ['Standart sayfa', 'Kurumsal ve bilgi sayfaları: içerik bölümleriyle serbestçe kurulur.'],
    'product_list' => ['Ürünler sayfası', 'Tüm ürün kategorilerinin listelendiği sayfa (/urunler). Kategori ve ürün adresleri bu sayfanın altındadır.'],
    'post_list' => ['Blog listesi', 'Blog yazılarının listelendiği sayfa (/blog).'],
    'not_found' => ['Sayfa bulunamadı (404)', 'Olmayan bir adrese gidildiğinde gösterilen sayfa.'],
  ];

  /** Sayfa ağacı: tüm sayfalar tek ekranda, iç içe; arama / süzme / sıralama tarayıcıda yapılır. */
  public function index(Request $request)
  {
    $this->authorize('view', Page::class);

    $lang = $this->contentLanguage();
    $all = Page::query()
      ->where('language_code', $lang)
      ->with(['pageslug', 'user', 'meta'])
      ->orderBy('order')
      ->orderBy('id')
      ->get();

    // Aynı sayfanın diğer dillerdeki sürümleri (dil rozetleri için tek sorgu).
    $connections = $all->pluck('language_connection_id')->filter()->unique()->values();
    $versions = $connections->isEmpty() ? collect() : Page::query()
      ->whereIn('language_connection_id', $connections)
      ->where('language_code', '!=', $lang)
      ->get(['id', 'language_code', 'status', 'language_connection_id'])
      ->groupBy('language_connection_id');

    $known = $all->pluck('id')->flip();
    $byParent = $all->groupBy(fn (Page $p) => $p->parent_id && isset($known[$p->parent_id]) ? $p->parent_id : 0);
    $prefix = rtrim(Locales::home($lang), '/'); // "", "/en", "/ger"
    $otherLangs = array_values(array_filter(Locales::all(), fn ($code) => $code !== $lang));

    $build = function ($parentId, string $parentPath, int $depth) use (&$build, $byParent, $versions, $prefix, $otherLangs): array {
      $items = $byParent->get($parentId, collect());
      if ($parentId === 0) {
        $items = $items->sortBy(fn (Page $p) => [array_search($p->type, ['home', 'product_list', 'post_list', 'standard', 'not_found']) === false ? 4 : array_search($p->type, ['home', 'product_list', 'post_list', 'standard', 'not_found']), $p->order, $p->id])->values();
      }

      return $items->map(function (Page $p) use (&$build, $versions, $prefix, $otherLangs, $parentPath, $depth) {
        $path = $p->type === 'home' ? ($prefix ?: '/') : $parentPath.'/'.($p->pageslug->url ?? '');
        $children = $p->type === 'home' ? [] : $build($p->id, $path, $depth + 1);
        $meta = $p->meta;
        $seo = $meta && trim((string) $meta->description) !== '' ? ($meta->title ? 'good' : 'mid') : 'none';
        $siblings = $p->language_connection_id ? $versions->get($p->language_connection_id, collect())->keyBy('language_code') : collect();

        return [
          'id' => $p->id,
          'title' => $p->title,
          'type' => $p->type,
          'status' => $p->status,
          'path' => $path,
          'depth' => $depth,
          'children' => $children,
          'descendants' => array_sum(array_map(fn ($c) => 1 + $c['descendants'], $children)),
          'seo' => $seo,
          'empty' => $p->hasNoContent(),
          'updated' => $p->updated_at,
          'author' => $p->user->user_name ?? null,
          'langs' => collect($otherLangs)->mapWithKeys(fn ($code) => [$code => $siblings->has($code) ? ['id' => $siblings[$code]->id, 'status' => $siblings[$code]->status] : null])->all(),
          'can_update' => auth()->user()->can('update', $p),
          'can_delete' => $p->type !== 'home' && auth()->user()->can('archive', $p),
        ];
      })->all();
    };

    $tree = $build(0, $prefix, 0);

    return view('admin.pages.list', [
      'tree' => $tree,
      'lang' => $lang,
      'otherLangs' => $otherLangs,
      'stats' => [
        'total' => $all->count(),
        'active' => $all->where('status', 'active')->count(),
        'draft' => $all->where('status', '!=', 'active')->count(),
        'empty' => $all->filter(fn (Page $p) => $p->status === 'active' && $p->hasNoContent())->count(),
      ],
      'canCreate' => auth()->user()->can('create', Page::class),
    ]);
  }

  /** Yayın durumunu değiştirir (listedeki anahtar). */
  public function setStatus(Request $request, Page $page): JsonResponse
  {
    $this->authorize('update', $page);
    $data = $request->validate(['status' => 'required|in:active,draft']);
    abort_if($page->type === 'home' && $data['status'] !== 'active', 422, 'Ana sayfa taslağa alınamaz.');

    $page->status = $data['status'];
    $page->save();

    // Taslak sayfaya giden menü bağlantıları sitede gizlenir: hangi menü öğelerinin kaybolduğunu panel bildirsin.
    $menus = $page->status === 'active' ? [] : \App\Support\MenuLinkStatus::menuItemsFor($page);

    return response()->json(['ok' => true, 'status' => $page->status, 'menu_hidden' => $menus]);
  }

  /** Kardeş sayfaların sırasını kaydeder (sürükle-bırak). Üst sayfa değişmez: adres yolu korunur. */
  public function reorder(Request $request): JsonResponse
  {
    $data = $request->validate(['parent' => 'nullable|integer', 'ids' => 'required|array|min:1', 'ids.*' => 'integer']);
    $ids = array_values(array_unique(array_map('intval', $data['ids'])));
    $pages = Page::query()
      ->whereIn('id', $ids)
      ->where('language_code', $this->contentLanguage())
      ->where('parent_id', $data['parent'] ?: null)
      ->get()
      ->keyBy('id');
    abort_if($pages->count() !== count($ids), 422, 'Sıralama geçersiz: sayfalar aynı üst sayfaya ait olmalı.');

    foreach ($ids as $i => $id) {
      $this->authorize('update', $pages[$id]);
      Page::query()->whereKey($id)->update(['order' => $i + 1]); // olaysız: güncelleme tarihi değişmez
    }
    \App\Support\SiteNavigation::flush();

    return response()->json(['ok' => true]);
  }

  /** Sayfayı (bölümleriyle) taslak olarak çoğaltır ve kopyanın düzenleme ekranına gider. */
  public function duplicate(Page $page)
  {
    $this->authorize('create', Page::class);
    abort_if($page->type === 'home', 422, 'Ana sayfa çoğaltılamaz.');

    $copy = $page->replicate(['pageslug_id', 'meta_id', 'language_connection_id', 'legacy_id', 'created_at', 'updated_at', 'deleted_at']);
    $copy->title = Str::limit($page->title, 235, '').' (kopya)';
    $copy->status = 'draft';
    $copy->user_id = auth()->id();
    $copy->order = (int) Page::query()->where('language_code', $page->language_code)->where('parent_id', $page->parent_id)->max('order') + 1;
    if ($page->meta) {
      $meta = $page->meta->replicate(['created_at', 'updated_at', 'deleted_at']);
      $meta->user_id = (int) auth()->id();
      $meta->save();
      $copy->meta_id = $meta->id;
    } else {
      $copy->meta_id = 0;
    }
    $copy->pageslug_id = $this->createSlugFor('Pageslug', $copy, $copy->singleVariable, null);
    $copy->saveQuietly();
    static::assignToSlug('Pageslug', $copy->pageslug_id, $copy->id);

    return redirect()->route('pages.edit', $copy)->with('success', '"'.$page->title.'" sayfasının taslak kopyası oluşturuldu. Başlığı ve adresini düzenleyip yayınlayabilirsiniz.');
  }

  /** Toplu işlem: yayınla / taslağa al / sil (alt sayfalarla birlikte, Çöp Kutusu'na). */
  public function bulk(Request $request): JsonResponse
  {
    $data = $request->validate([
      'action' => 'required|in:publish,draft,delete',
      'ids' => 'required|array|min:1|max:500',
      'ids.*' => 'integer',
    ]);
    $pages = Page::query()->whereIn('id', $data['ids'])->where('language_code', $this->contentLanguage())->get();
    $done = 0;
    $skipped = 0;
    $menuHidden = [];

    foreach ($pages as $page) {
      if ($data['action'] === 'delete') {
        if ($page->type === 'home' || ! auth()->user()->can('archive', $page)) {
          $skipped++;

          continue;
        }
        $this->deleteWithDescendants($page);
        $done++;

        continue;
      }
      if (! auth()->user()->can('update', $page) || ($page->type === 'home' && $data['action'] === 'draft')) {
        $skipped++;

        continue;
      }
      $page->status = $data['action'] === 'publish' ? 'active' : 'draft';
      $page->save();
      if ($page->status !== 'active') {
        array_push($menuHidden, ...\App\Support\MenuLinkStatus::menuItemsFor($page));
      }
      $done++;
    }
    \App\Support\SiteNavigation::flush();

    return response()->json(['ok' => true, 'done' => $done, 'skipped' => $skipped, 'menu_hidden' => array_values(array_unique($menuHidden))]);
  }

  /** Sayfayı ve tüm alt sayfalarını Çöp Kutusu'na taşır (geri alınabilir). */
  protected function deleteWithDescendants(Page $page): int
  {
    $count = 0;
    foreach (Page::query()->where('parent_id', $page->id)->get() as $child) {
      $count += $this->deleteWithDescendants($child);
    }
    $page->delete();

    return $count + 1;
  }

  public function create(Request $request, BlockService $blocks)
  {
    $this->authorize('create', Page::class);
    $type = array_key_exists($request->input('type'), self::TYPES) ? $request->input('type') : 'standard';

    return view('admin.pages.create', [
      'parent_pages' => $this->parentPages(),
      'presetBlocks' => $this->presetBlocks($type, $blocks, $request->filled('parent')),
    ]);
  }

  public function store(Request $request, BlockService $blocks)
  {
    $this->authorize('create', Page::class);
    $this->validatePage($request);

    $page = new Page;
    $page->type = $request->input('template');
    $this->fill($page, $request, $blocks);
    if ($page->blocks === [] || $page->blocks === null) {
      $page->blocks = $this->presetBlocks($page->type, $blocks, (bool) $page->parent_id);
    }
    $page->language_code = $this->contentLanguage();
    $page->user_id = auth()->id();
    $page->order = (int) Page::query()->max('order') + 1;
    $page->meta_id = $this->saveMetaFor($page, $request);
    $page->pageslug_id = $this->createSlugFor('Pageslug', $page, $page->singleVariable, $request->input('permalink'));
    $page->saveQuietly();
    static::assignToSlug('Pageslug', $page->pageslug_id, $page->id);
    Redirect::release(Locales::url($page));

    return redirect()->to(route('pages.index').'#p'.$page->id)->with('success', __('admin.PageCreated'));
  }

  public function edit(Page $page)
  {
    $this->authorize('update', $page);
    $this->rememberContentLanguage($page);

    return view('admin.pages.edit', ['page' => $page, 'parent_pages' => $this->parentPages($page)]);
  }

  public function update(Request $request, Page $page, BlockService $blocks)
  {
    $this->authorize('update', $page);
    $this->validatePage($request, $page);

    $before = $this->pathsOf($page);
    $page->type = $request->input('template', $page->type);
    $this->fill($page, $request, $blocks);
    $page->meta_id = $this->saveMetaFor($page, $request);
    if (! in_array($page->type, ['home', 'not_found'], true)) {
      $this->changeSlugFor('Pageslug', $page, $page->singleVariable, $page->pageslug_id, $request->input('permalink'));
    }
    $page->save();
    $moved = $this->redirectMovedPaths($before, $page);
    \App\Support\SiteNavigation::flush();

    $message = __('admin.PageUpdated').($moved > 0 ? " Adresi değişen {$moved} sayfa için eski adresler otomatik olarak yeni adrese yönlendirildi." : '');

    return redirect()->to(route('pages.index').'#p'.$page->id)->with('success', $message);
  }

  /** Sayfanın ve tüm alt sayfalarının şu anki adres yolları: [kimlik => '/hakkimizda/tarihcemiz']. */
  protected function pathsOf(Page $page): array
  {
    $paths = [];
    $walk = function (Page $p) use (&$walk, &$paths) {
      $p->unsetRelation('parent');
      $p->load('pageslug');
      $paths[$p->id] = '/'.trim($p->link(), '/');
      foreach (Page::query()->where('parent_id', $p->id)->get() as $child) {
        $walk($child);
      }
    };
    $walk($page);

    return $paths;
  }

  /** Adresi (adres kısmı ya da üst sayfa) değişen sayfalar için eski adresten yeniye 301 yönlendirmesi yazar. */
  protected function redirectMovedPaths(array $before, Page $page): int
  {
    $after = $this->pathsOf($page);
    $count = 0;
    foreach ($before as $id => $old) {
      $new = $after[$id] ?? null;
      if ($new === null || $new === $old) {
        continue;
      }
      Redirect::moved($old, $new);
      $count++;
    }

    return $count;
  }

  public function destroy(Request $request, Page $page)
  {
    $this->authorize('archive', $page);
    abort_if($page->type === 'home', 422, 'Ana sayfa silinemez.');

    $children = Page::query()->where('parent_id', $page->id)->count();
    if ($children > 0 && ! $request->boolean('with_children')) {
      $message = "Bu sayfanın {$children} alt sayfası var. Alt sayfalarıyla birlikte silmeniz gerekir.";

      return $request->expectsJson()
        ? response()->json(['ok' => false, 'message' => $message], 422)
        : redirect()->route('pages.index')->with('error', $message);
    }
    $deleted = $this->deleteWithDescendants($page);
    \App\Support\SiteNavigation::flush();

    if ($request->expectsJson()) {
      return response()->json(['ok' => true, 'deleted' => $deleted]);
    }

    return redirect()->route('pages.index')->with('success', __('admin.PageDeleted'));
  }

  protected function parentPages(?Page $except = null)
  {
    return Page::query()
      ->where('language_code', $this->contentLanguage())
      ->where('type', 'standard')
      ->whereNull('parent_id')
      ->when($except, fn ($q) => $q->where('id', '<>', $except->id))
      ->with('childs.childs')
      ->orderBy('title')
      ->get();
  }

  /** Bir sayfanın tüm alt sayfalarının kimlikleri. */
  protected function descendantIds(Page $page): array
  {
    $ids = [];
    $queue = [$page->id];
    while ($queue) {
      $children = Page::query()->whereIn('parent_id', $queue)->pluck('id')->all();
      $ids = array_merge($ids, $children);
      $queue = $children;
    }

    return $ids;
  }

  protected function validatePage(Request $request, ?Page $page = null): void
  {
    $request->validate([
      'title' => 'required|string|max:255',
      'template' => 'required|in:'.implode(',', array_keys(self::TYPES)),
      'status' => 'nullable|in:active,draft',
      'show_in_menu' => 'nullable|boolean',
      'parent' => 'nullable|integer|exists:pages,id',
      'cover_image_id' => 'nullable|integer',
      'permalink' => 'nullable|string|max:255',
    ], [], ['title' => 'Başlık', 'template' => 'Şablon']);

    // Bir sayfa kendisinin ya da alt sayfalarının altına taşınamaz (döngü olur).
    if ($page && $request->filled('parent')) {
      $parent = (int) $request->input('parent');
      if ($parent === $page->id || in_array($parent, $this->descendantIds($page), true)) {
        throw \Illuminate\Validation\ValidationException::withMessages(['parent' => 'Sayfa kendi altına ya da alt sayfalarından birinin altına taşınamaz.']);
      }
    }
  }

  protected function fill(Page $page, Request $request, BlockService $blocks): void
  {
    $page->title = $request->input('title');
    $page->status = $page->type === 'home' ? 'active' : ($request->input('status') ?: ($page->status ?: 'active'));
    $page->show_in_menu = $request->has('show_in_menu') ? $request->boolean('show_in_menu') : ($page->show_in_menu ?? true);
    $page->parent_id = $page->type === 'standard' ? ($request->input('parent') ?: null) : null;
    $page->cover_image_id = $request->input('cover_image_id') ?: null;
    $page->schema = $request->input('schema');
    $page->blocks = $blocks->sanitizeForModule($request->input('blocks_json', '[]'), 'pages');
  }

  /** Yeni sayfanın şablonuna göre başlangıç bölümleri. */
  protected function presetBlocks(string $type, BlockService $blocks, bool $inSection = false): array
  {
    $types = match ($type) {
      'post_list' => ['page-header', 'blog-list'],
      'product_list' => ['page-header', 'product-cards', 'contact-form'],
      'home' => ['home-hero', 'product-cards', 'blog-latest', 'contact-form'],
      'not_found' => ['page-header'],
      default => ['page-header', 'rich-text'],
    };

    return array_map(fn ($t) => is_array($t) ? $blocks->createBlock($t[0], $t[1]) : $blocks->createBlock($t), $types);
  }

  public function createVersion(Request $request, Page $page): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $page);

    try {
      $description = $request->input('description', 'Otomatik yedek');
      
      \Log::info('Creating version for page', [
        'page_id' => $page->id,
        'page_title' => $page->title,
        'blocks' => $page->blocks,
        'description' => $description
      ]);

      $version = $page->createVersion($description);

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
        'page_id' => $page->id,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      
      return response()->json([
        'success' => false,
        'error' => 'Versiyon oluşturulurken hata: ' . $e->getMessage()
      ], 500);
    }
  }

  public function getVersions(Page $page): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $page);

    try {
      $versions = $page->versions()->orderBy('created_at', 'desc')->get();

      return response()->json([
        'success' => true,
        'versions' => $versions
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'error' => 'Versiyonlar alınırken hata: ' . $e->getMessage()
      ], 500);
    }
  }

  public function restoreVersion(Request $request, Page $page): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $page);

    try {
      $versionId = $request->input('version_id');

      if ($page->restoreVersion($versionId)) {
        return response()->json([
          'success' => true,
          'message' => 'Versiyon başarıyla geri yüklendi'
        ]);
      } else {
        return response()->json([
          'success' => false,
          'error' => 'Versiyon bulunamadı'
        ], 404);
      }
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'error' => 'Versiyon geri yüklenirken hata: ' . $e->getMessage()
      ], 500);
    }
  }

  public function deleteVersion(Request $request, Page $page): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $page);

    try {
      $versionId = $request->input('version_id');
      $version = $page->versions()->find($versionId);

      if (!$version) {
        return response()->json([
          'success' => false,
          'error' => 'Versiyon bulunamadı'
        ], 404);
      }

      // Aktif versiyonu silmeye izin verme
      if ($version->is_active) {
        return response()->json([
          'success' => false,
          'error' => 'Aktif versiyon silinemez'
        ], 400);
      }

      $version->delete();

      return response()->json([
        'success' => true,
        'message' => 'Versiyon başarıyla silindi'
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'error' => 'Versiyon silinirken hata: ' . $e->getMessage()
      ], 500);
    }
  }

  public function compareVersions(Request $request, Page $page): \Illuminate\Http\JsonResponse
  {
    $this->authorize('update', $page);

    try {
      $version1Id = $request->input('version1_id');
      $version2Id = $request->input('version2_id');

      $version1 = $page->versions()->find($version1Id);
      $version2 = $page->versions()->find($version2Id);

      if (!$version1 || !$version2) {
        return response()->json([
          'success' => false,
          'error' => 'Versiyon bulunamadı'
        ], 404);
      }

      $comparison = $version1->compareWith($version2);

      return response()->json([
        'success' => true,
        'comparison' => $comparison,
        'version1' => $version1,
        'version2' => $version2
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'error' => 'Versiyon karşılaştırılırken hata: ' . $e->getMessage()
      ], 500);
    }
  }
}
