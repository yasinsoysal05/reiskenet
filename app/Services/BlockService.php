<?php

namespace App\Services;

use App\Helpers\BlockHelper;
use App\Support\AdminLinkOptions;
use App\Support\Blocks\BlockDefinitions;
use App\Support\SiteIcons;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Blok sistemi: tanımlar (BlockDefinitions), veri normalizasyonu ve ön yüz render'ı.
 *
 * Kayıtlı blok biçimi: {"id": "b_xxx", "type": "hero-video", "data": {...alanlar}}.
 * Şablonlar resources/views/site/blocks/{type}.blade.php içinde; $d (alanlar varsayılanlarla
 * birleşmiş) ve $ctx (sayfa, önceki/sonraki blok tipi) alır.
 */
class BlockService
{
    protected static ?array $definitions = null;

    public function definitions(): array
    {
        return static::$definitions ??= BlockDefinitions::all();
    }

    public function getBlockDefinitions(): array
    {
        return $this->definitions();
    }

    public function getBlockDefinition(?string $type): ?array
    {
        return $this->definitions()[$type ?? ''] ?? null;
    }

    public function blockAllowedForModule(string $type, string $module): bool
    {
        $definition = $this->getBlockDefinition($type);

        return $definition !== null && in_array($module, $definition['modules'] ?? [], true);
    }

    /** @return array<string, array> modülde kullanılabilen tanımlar */
    public function forModule(string $module): array
    {
        return array_filter(
            $this->definitions(),
            fn (array $definition) => in_array($module, $definition['modules'] ?? [], true)
        );
    }

    /** Alan varsayılanlarından boş blok verisi üretir. */
    public function defaultData(string $type): array
    {
        $definition = $this->getBlockDefinition($type);
        if (! $definition) {
            return [];
        }

        return $this->defaultsForFields($definition['fields'] ?? []);
    }

    protected function defaultsForFields(array $fields): array
    {
        $data = [];
        foreach ($fields as $name => $field) {
            $type = $field['type'] ?? 'text';
            if (array_key_exists('default', $field)) {
                $data[$name] = $field['default'];
            } elseif (in_array($type, ['list', 'repeater', 'multiselect', 'posts', 'blocks'], true)) {
                $data[$name] = [];
            } elseif ($type === 'toggle') {
                $data[$name] = false;
            } else {
                $data[$name] = '';
            }
        }

        return $data;
    }

    public function createBlock(string $type, array $data = []): array
    {
        return [
            'id' => 'b_'.Str::lower(Str::random(10)),
            'type' => $type,
            'data' => array_replace($this->defaultData($type), $data),
        ];
    }

    /**
     * Eski (alanları kökte / settings içinde tutan) blokları da {id, type, data} biçimine çevirir.
     */
    public function normalize($block): ?array
    {
        if (! is_array($block) || empty($block['type'])) {
            return null;
        }

        if (isset($block['data']) && is_array($block['data'])) {
            $data = $block['data'];
        } else {
            $settings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
            $root = array_diff_key($block, array_flip(['id', 'type', 'settings', 'data', 'created_at', 'updated_at']));
            $data = array_replace($root, $settings);
        }

        $type = (string) $block['type'];
        $out = [
            'id' => (string) ($block['id'] ?? ('b_'.Str::lower(Str::random(10)))),
            'type' => $type,
            'data' => $this->migrate($type, $this->stripUiKeys($data)),
        ];
        // Panelde "gizle" ile kapatılan bölüm sitede çizilmez ama içerikte kalır.
        if (! empty($block['hidden'])) {
            $out['hidden'] = true;
        }

        return $out;
    }

    /** Editörün kendi kullandığı "_" ile başlayan anahtarlar (ör. sıralama kimliği) kaydedilmez. */
    protected function stripUiKeys(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && str_starts_with($key, '_')) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = $this->stripUiKeys($value);
            }
        }

        return $data;
    }

    /** Eski biçimdeki blok verisini güncel şemaya taşır (şema değişince burada dönüştürülür). */
    protected function migrate(string $type, array $data): array
    {
        return $data;
    }

    /** @return list<array> */
    public function normalizeAll($blocks): array
    {
        $blocks = BlockHelper::safeDecodeBlocks($blocks);
        $out = [];
        foreach ($blocks as $block) {
            $normalized = $this->normalize($block);
            if ($normalized && $this->getBlockDefinition($normalized['type'])) {
                $out[] = $normalized;
            }
        }

        return $out;
    }

    /** Admin'den gelen blok listesini temizler: bilinmeyen tipler atılır, modüle uymayanlar çıkarılır. */
    public function sanitizeForModule($blocks, string $module): array
    {
        $out = [];
        $seenUnique = [];
        foreach ($this->normalizeAll($blocks) as $block) {
            $definition = $this->getBlockDefinition($block['type']);
            if (! in_array($module, $definition['modules'] ?? [], true)) {
                continue;
            }
            if (! empty($definition['unique'])) {
                if (isset($seenUnique[$block['type']])) {
                    continue;
                }
                $seenUnique[$block['type']] = true;
            }
            $out[] = $block;
        }

        return $out;
    }

    public function validateBlock($block): bool
    {
        $normalized = $this->normalize($block);

        return $normalized !== null && $this->getBlockDefinition($normalized['type']) !== null;
    }

    /** İçerikteki belirli tipte ilk bloğun verisi (varsayılanlarla). */
    public function firstData($blocks, string $type): array
    {
        foreach ($this->normalizeAll($blocks) as $block) {
            if ($block['type'] === $type) {
                return array_replace($this->defaultData($type), $block['data']);
            }
        }

        return $this->defaultData($type);
    }

    public function renderBlock($block, $context = 'frontend', array $ctx = []): string
    {
        $block = $this->normalize($block);
        if (! $block) {
            return '';
        }

        $view = 'site.blocks.'.$block['type'];
        if (! $this->getBlockDefinition($block['type']) || ! View::exists($view)) {
            return '';
        }

        $data = array_replace($this->defaultData($block['type']), $block['data']);
        if ($context === 'frontend' && app()->getLocale() !== \App\Support\Locales::base()) {
            $data = $this->translateUiDefaults($data);
        }

        try {
            return View::make($view, [
                'd' => $data,
                'block' => $block,
                'ctx' => $ctx,
                'context' => $context,
            ])->render();
        } catch (\Throwable $e) {
            if (config('app.debug')) {
                throw $e;
            }
            Log::error('Blok render hatası', ['type' => $block['type'], 'error' => $e->getMessage()]);

            return '';
        }
    }

    /**
     * Blok alanlarındaki varsayılan Türkçe arayüz metinleri ("Detaylı bilgi", "Devamını oku"…) Almanca / İngilizce sayfada o dilin
     * karşılığıyla gösterilir. Yalnızca çeviri dosyasında (`lang/{dil}.json`) birebir karşılığı olan metinler çevrilir; elle yazılmış
     * içeriğe dokunulmaz.
     */
    protected function translateUiDefaults(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->translateUiDefaults($v), $value);
        }
        if (is_string($value) && $value !== '' && mb_strlen($value) <= 60 && app('translator')->hasForLocale($value)) {
            return __($value);
        }

        return $value;
    }

    /**
     * @param  array  $ctx  ['page' => model, ...] — her bloğa önceki/sonraki blok tipi de eklenir
     */
    public function renderBlocks($blocks, $context = 'frontend', array $ctx = []): string
    {
        $blocks = $this->visible($blocks);

        return $this->renderList($blocks, $context, $ctx);
    }

    /** İç içe blok listesi (alan tipi `blocks`). */
    public function renderNested($blocks, array $ctx = []): string
    {
        return $this->renderList($this->visible($blocks), 'frontend', ['nested' => true] + $ctx);
    }

    /** @return list<array> gizli olmayan, normalize edilmiş bloklar */
    public function visible($blocks): array
    {
        return array_values(array_filter($this->normalizeAll($blocks), fn (array $block) => empty($block['hidden'])));
    }

    /** Blok listesini sırayla çizer. Her blok kendi <section> yapısını üretir (Reiskenet tasarımı). */
    protected function renderList(array $blocks, string $context, array $ctx): string
    {
        // Panel önizlemesinde her bölümün önüne işaret konur; editör tıklanan bölüme kayar.
        $markers = app()->bound('blocks.preview');
        $this->preloadImages($blocks);
        $html = '';
        foreach ($blocks as $i => $block) {
            $part = $this->renderBlock($block, $context, $ctx + [
                'index' => $i,
                'prev' => $blocks[$i - 1]['type'] ?? null,
                'next' => $blocks[$i + 1]['type'] ?? null,
            ]);
            if ($part === '') {
                continue;
            }
            $html .= ($markers ? '<!--be:'.e($block['id']).'-->' : '').$part."\n";
        }

        return $html;
    }

    /** Kütüphane kimliğiyle saklanan görsellerin yollarını tek sorguda hazırlar. */
    protected function preloadImages(array $blocks): void
    {
        $ids = [];
        $this->mapFields($blocks, function ($value, array $field) use (&$ids) {
            if (($field['type'] ?? '') === 'image' && is_numeric($value)) {
                $ids[] = (int) $value;
            }

            return $value;
        });
        \App\Models\Media::preloadImageUrls($ids);
    }

    /**
     * Sayfa gövdesi. (Eski sürümle uyum için dizi döner: header her zaman "dark".)
     *
     * @return array{html: string, header: string}
     */
    public function renderPage($blocks, array $ctx = []): array
    {
        return ['header' => 'dark', 'html' => $this->renderBlocks($blocks, 'frontend', $ctx)];
    }

    /** "Bölüm ekle" penceresindeki tasarım görseli (php artisan blocks:previews ile üretilir). */
    public function previewImage(string $type): ?array
    {
        $file = 'assets/img/block-previews/'.$type.'.jpg';
        $path = public_path($file);
        if (! is_file($path)) {
            return null;
        }
        [$width, $height] = @getimagesize($path) ?: [0, 0];

        return ['url' => asset($file).'?v='.filemtime($path), 'width' => $width, 'height' => $height];
    }

    /**
     * Seçenekleri veritabanından gelen alanlar ('options' => 'post_categories') için gerçek listeyi üretir.
     * Değer olarak kategori adresi (slug) saklanır: diller ve kurulumlar arasında aynı kalır.
     */
    public function resolveOptions(array $fields): array
    {
        foreach ($fields as $name => $field) {
            if (isset($field['fields']) && is_array($field['fields'])) {
                $fields[$name]['fields'] = $this->resolveOptions($field['fields']);
            }
            if (($field['options'] ?? null) === 'product_categories') {
                $fields[$name]['options'] = ['' => 'Seçiniz'] + \App\Models\ProductCategory::query()
                    ->where('language_code', \App\Support\Locales::admin())
                    ->orderBy('order')
                    ->pluck('title', 'slug')
                    ->all();
            }
            if (($field['options'] ?? null) === 'products') {
                $fields[$name]['options'] = \App\Models\Product::query()
                    ->where('language_code', \App\Support\Locales::admin())
                    ->orderBy('order')->orderBy('id')
                    ->get(['id', 'title', 'short_title'])
                    ->mapWithKeys(fn ($product) => [$product->id => $product->name()])
                    ->all();
            }
            if (($field['options'] ?? null) === 'post_categories') {
                $fields[$name]['options'] = ['' => 'Tüm kategoriler'] + \App\Models\Category::query()
                    ->where('type', 'post_category')
                    ->where('language_code', \App\Support\Locales::admin())
                    ->with('categoryslug')
                    ->orderBy('order')
                    ->get()
                    ->filter(fn ($category) => $category->categoryslug)
                    ->mapWithKeys(fn ($category) => [$category->categoryslug->url => $category->title])
                    ->all();
            }
        }

        return $fields;
    }

    /**
     * Bölüm verisindeki kategori ve ürün seçimlerini başka dile taşır: dil sürümü oluşturulurken Türkçe kategori / ürünler
     * o dildeki karşılıklarıyla değişir. Karşılığı olmayan ürün seçimden çıkar.
     */
    public function translateCategoryFields($blocks, string $from, string $to): array
    {
        return $this->mapFields(is_array($blocks) ? $blocks : [], fn ($value, array $field) => match ($field['options'] ?? null) {
            'post_categories' => \App\Support\Locales::translateCategorySlug((string) $value, $from, $to),
            'product_categories' => $this->translateProductCategory((string) $value, $from, $to),
            'products' => \App\Models\Product::query()->whereIn('id', array_map('intval', (array) $value))->get()
                ->sortBy(fn ($product) => array_search((string) $product->id, array_map('strval', (array) $value), true))
                ->map(fn ($product) => $product->language_code === $to ? $product->id : \App\Support\Locales::versions($product)->get($to)?->id)
                ->filter()->values()->all(),
            default => $value,
        });
    }

    private function translateProductCategory(string $slug, string $from, string $to): string
    {
        $category = $slug === '' ? null : \App\Models\ProductCategory::query()->where('language_code', $from)->where('slug', $slug)->first();

        return $category ? (\App\Support\Locales::versions($category)->get($to)?->slug ?? $slug) : $slug;
    }

    /**
     * Blok verisindeki her alanı (tekrar eden öğelerin alt alanları ve iç içe bloklar dahil) dönüştürür.
     *
     * @param  callable(mixed $value, array $field, array $data): mixed  $callback  $data: alanın bulunduğu blok / öğe
     */
    public function mapFields(array $blocks, callable $callback): array
    {
        $map = function (array $data, array $fields) use (&$map, $callback): array {
            $out = $data;
            foreach ($fields as $name => $field) {
                if (! isset($data[$name])) {
                    continue;
                }
                $type = $field['type'] ?? '';
                if ($type === 'blocks' && is_array($data[$name])) {
                    $out[$name] = $this->mapFields($data[$name], $callback);
                } elseif ($type === 'repeater' && is_array($data[$name])) {
                    $out[$name] = array_map(fn ($item) => is_array($item) ? $map($item, $field['fields'] ?? []) : $item, $data[$name]);
                } else {
                    $out[$name] = $callback($data[$name], $field, $data);
                }
            }

            return $out;
        };

        return array_map(function ($block) use ($map) {
            if (is_array($block) && isset($block['type']) && is_array($block['data'] ?? null)) {
                $block['data'] = $map($block['data'], $this->getBlockDefinition($block['type'])['fields'] ?? []);
            }

            return $block;
        }, $blocks);
    }

    /** Admin blok editörüne gönderilen yapılandırma. */
    public function editorConfig(string $module, ?string $pageType = null): array
    {
        $types = [];
        foreach ($this->forModule($module) as $type => $definition) {
            $types[$type] = [
                'name' => $definition['name'],
                'icon' => $definition['icon'] ?? 'ti ti-square',
                'description' => $definition['description'] ?? '',
                'category' => $definition['category'] ?? 'content',
                'unique' => (bool) ($definition['unique'] ?? false),
                'fields' => $this->resolveOptions($definition['fields'] ?? []),
                'defaults' => $this->defaultData($type),
                'preview' => $this->previewImage($type),
            ];
        }

        return [
            'module' => $module,
            'pageType' => $pageType,
            'types' => $types,
            'categories' => BlockDefinitions::categories(),
            'presets' => array_values(array_filter(BlockDefinitions::presets(), fn ($p) => isset($types[$p['type']]))),
            'icons' => SiteIcons::adminMap(),
            'iconSprite' => asset('assets/icons/lucide-sprite.svg').'?v='.@filemtime(public_path('assets/icons/lucide-sprite.svg')),
            'iconIndex' => asset('assets/icons/lucide-index.json').'?v='.@filemtime(public_path('assets/icons/lucide-index.json')),
            'links' => AdminLinkOptions::all(),
            'uploadUrl' => route('admin.blocks.upload'),
            'media' => [
                'list' => route('admin.blocks.media'),
                'lookup' => route('admin.blocks.media.lookup'),
                'update' => url('admin/blocks/media'),
                'upload' => route('admin.blocks.upload'),
            ],
            'posts' => [
                'list' => route('admin.blocks.posts'),
                'lookup' => route('admin.blocks.posts.lookup'),
            ],
            'previewUrl' => route('blocks.livePreview'),
        ];
    }
}
