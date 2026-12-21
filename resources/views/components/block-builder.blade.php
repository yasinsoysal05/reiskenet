{{-- Eski çağrılarla uyumluluk: tüm blok editörü components/block-editor.blade.php içinde. --}}
@include('components.block-editor', ['blocks' => $blocks ?? [], 'fieldName' => $fieldName ?? 'blocks_json', 'module' => $module ?? 'pages', 'pageType' => $pageType ?? null])
