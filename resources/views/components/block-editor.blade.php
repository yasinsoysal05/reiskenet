{{--
  Şema tabanlı blok editörü (davranış: public/assets/js/block-editor.js, stil: public/assets/css/block-editor.css).
  Blok tipleri ve alanları app/Support/Blocks/BlockDefinitions.php'den gelir; form otomatik üretilir.
  Kayıt: gizli <input name="{{ $fieldName }}"> içinde JSON — [{"id","type","data":{...},"hidden"?}].

  @include('components.block-builder', ['blocks' => [...], 'fieldName' => 'blocks_json', 'module' => 'pages'])
  module: pages | posts | categories | footer
--}}
@php
    $service = app(\App\Services\BlockService::class);
    $module = $module ?? 'pages';
    $fieldName = $fieldName ?? 'blocks_json';
    $editorId = 'be_'.preg_replace('/[^a-z0-9_]/i', '_', $module);
    // Düzenlenen kaydın kimliği (önizleme kaydı veritabanından alıp formdaki değerleri üzerine uygular).
    $routeItem = collect(request()->route()?->parameters() ?? [])->first();
    $itemId = $routeItem instanceof \Illuminate\Database\Eloquent\Model ? $routeItem->getKey() : (is_numeric($routeItem) ? (int) $routeItem : null);
    $config = $service->editorConfig($module, $pageType ?? null) + [
        'required' => [
            'footer' => ['footer'],
            'products' => [\App\Support\Blocks\ProductHero::TYPE],
        ][$module] ?? [],
        'itemId' => $itemId,
        // Yazı seçicisi yalnızca düzenlenen içeriğin dilindeki yazıları listeler.
        'language' => $routeItem instanceof \Illuminate\Database\Eloquent\Model && ! empty($routeItem->language_code) ? $routeItem->language_code : \App\Support\Locales::admin(),
        'groups' => \App\Support\Blocks\BlockDefinitions::groups(),
    ];
    $initial = $service->sanitizeForModule($blocks ?? [], $module);
@endphp

<div class="block-editor" id="{{ $editorId }}" data-module="{{ $module }}">
  <input type="hidden" name="{{ $fieldName }}" data-be-input value="{{ json_encode($initial, JSON_UNESCAPED_UNICODE) }}">

  <div class="be-toolbar">
    <span class="be-count" data-be-count></span>
    <span class="be-fixed-note" data-be-fixed hidden><i class="ti ti-lock me-1"></i>Bu içeriğin düzeni tasarımda sabit; alanları aşağıdan düzenleyin.</span>
    <button type="button" class="be-issues" data-be-issues hidden title="İlk eksik alana git"><i class="ti ti-alert-triangle"></i><span></span></button>
    <div class="btn-group be-history" role="group" aria-label="Geri al / yinele">
      <button type="button" class="btn btn-sm btn-icon btn-label-secondary" data-be-undo disabled title="Geri al (Ctrl+Z)"><i class="ti ti-arrow-back-up"></i></button>
      <button type="button" class="btn btn-sm btn-icon btn-label-secondary" data-be-redo disabled title="Yinele (Ctrl+Shift+Z)"><i class="ti ti-arrow-forward-up"></i></button>
    </div>
    <button type="button" class="btn btn-sm btn-label-secondary" data-be-toggle-all hidden></button>
    <button type="button" class="btn btn-sm btn-label-secondary" data-be-paste hidden><i class="ti ti-clipboard-check me-1"></i><span>Yapıştır</span></button>
    <button type="button" class="btn btn-sm btn-label-primary" data-be-preview><i class="ti ti-eye me-1"></i>Önizle</button>
    <button type="button" class="btn btn-sm btn-primary" data-be-add><i class="ti ti-plus me-1"></i>Bölüm ekle</button>
  </div>

  <div class="be-blocks" data-be-list></div>

  <div class="be-empty" data-be-empty hidden>
    <i class="ti ti-layout-grid-add"></i>
    <div class="fw-semibold mb-1">Henüz bölüm yok</div>
    <div class="small mb-3">Sayfayı hazır bölümlerden oluşturun; her bölümün tasarımını eklemeden önce görebilirsiniz.</div>
    <div class="d-flex justify-content-center gap-2">
      <button type="button" class="btn btn-primary btn-sm" data-be-add><i class="ti ti-plus me-1"></i>Bölüm ekle</button>
      <button type="button" class="btn btn-label-secondary btn-sm" data-be-paste hidden><i class="ti ti-clipboard-check me-1"></i><span>Yapıştır</span></button>
    </div>
  </div>
</div>

@include('components.block-assets')
@once
  <script src="{{ asset('vendor/laravel-ckeditor/ckeditor.js') }}"></script>
  <script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>
  <script src="{{ asset('assets/js/be-posts.js') }}?v={{ @filemtime(public_path('assets/js/be-posts.js')) }}"></script>
  <script src="{{ asset('assets/js/block-editor.js') }}?v={{ @filemtime(public_path('assets/js/block-editor.js')) }}"></script>
  <script src="{{ asset('assets/js/block-editor-tools.js') }}?v={{ @filemtime(public_path('assets/js/block-editor-tools.js')) }}"></script>
@endonce

<script>
  window.BlockEditor.init(document.getElementById(@json($editorId)), @json($config));
</script>
