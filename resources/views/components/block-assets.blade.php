{{--
  Blok editörü ve medya seçicinin ortak dosyaları (sayfa başına bir kez yüklenir).
  Hem blok editörü (components/block-editor) hem de kapak / logo gibi tekil görsel seçimi (components/modal/image) kullanır.
--}}
@once
  <link rel="stylesheet" href="{{ asset('assets/css/block-editor.css') }}?v={{ @filemtime(public_path('assets/css/block-editor.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/be-media.css') }}?v={{ @filemtime(public_path('assets/css/be-media.css')) }}">
  <script src="{{ asset('assets/js/be-media.js') }}?v={{ @filemtime(public_path('assets/js/be-media.js')) }}"></script>
  @php
    $mediaConfig = [
        'list' => route('admin.blocks.media'),
        'lookup' => route('admin.blocks.media.lookup'),
        'update' => url('admin/blocks/media'),
        'upload' => route('admin.blocks.upload'),
    ];
  @endphp
  <script>window.BEMedia.configure(@json($mediaConfig));</script>
@endonce
