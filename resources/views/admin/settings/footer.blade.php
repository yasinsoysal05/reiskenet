@extends('layouts/layoutMaster')

@section('title', 'Footer')

@section('content')
@include('components.block-assets')
<link rel="stylesheet" href="{{ asset('assets/css/footer-editor.css') }}?v={{ @filemtime(public_path('assets/css/footer-editor.css')) }}">

@php
    $name = \App\Support\Locales::adminName($language);
    $others = array_values(array_diff(\App\Support\Locales::all(), [$language]));
@endphp
<div class="fe" id="footer-editor">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <div>
      <h4 class="mb-1">Footer</h4>
      <p class="text-muted mb-0">Bir içeriğe tıklayıp düzenleyin, sürükleyerek sütunlar arasında taşıyın.</p>
    </div>
    <form method="POST" action="{{ route('settings.footer.update', ['dil' => $language]) }}" data-form>
      @csrf
      @method('PUT')
      <input type="hidden" name="layout" data-json>
      <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Kaydet</button>
    </form>
  </div>

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <ul class="nav nav-pills" aria-label="Footer dili">
      @foreach (\App\Support\Locales::all() as $code)
        <li class="nav-item"><a class="nav-link {{ $code === $language ? 'active' : '' }}" @if ($code === $language) aria-current="page" @endif href="{{ route('settings.footer.edit', ['dil' => $code]) }}">{{ \App\Support\Locales::adminName($code) }}</a></li>
      @endforeach
    </ul>
    <div class="d-flex flex-wrap gap-2">
      @if ($others)
        <div class="dropdown">
          <button type="button" class="btn btn-sm btn-label-secondary dropdown-toggle" data-bs-toggle="dropdown">Başka dilden kopyala</button>
          <ul class="dropdown-menu dropdown-menu-end">
            @foreach ($others as $code)
              <li><a class="dropdown-item" href="{{ route('settings.footer.edit', ['dil' => $language, 'kopya' => $code]) }}">{{ \App\Support\Locales::adminName($code) }} footer'ını kopyala</a></li>
            @endforeach
          </ul>
        </div>
      @endif
      @if ($isSaved)
        <form method="POST" action="{{ route('settings.footer.reset', ['dil' => $language]) }}" data-reset data-confirm="{{ $name }} footer'daki değişiklikleriniz silinsin ve ilk hâline dönülsün mü?">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-sm btn-label-danger">Varsayılana dön</button>
        </form>
      @endif
    </div>
  </div>

  @if ($copiedFrom)
    <div class="alert alert-warning" role="status">{{ \App\Support\Locales::adminName($copiedFrom) }} footer yüklendi; bağlantılar {{ $name }} sayfalara çevrildi. Yazıları kontrol edip <strong>Kaydet</strong>'e basın.</div>
  @endif

  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
      <h5 class="mb-0">Önizleme</h5>
      <div class="btn-group btn-group-sm" role="group" aria-label="Önizleme genişliği">
        <button type="button" class="btn btn-outline-secondary active" data-device="1280">Masaüstü</button>
        <button type="button" class="btn btn-outline-secondary" data-device="820">Tablet</button>
        <button type="button" class="btn btn-outline-secondary" data-device="390">Telefon</button>
      </div>
    </div>
    <div class="fe-preview" data-preview><iframe title="Footer önizlemesi" sandbox="allow-same-origin" tabindex="-1"></iframe></div>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <h5 class="mb-0 me-auto">Sütunlar</h5>
        <div class="d-flex align-items-center gap-2"><span class="small">Sütun sayısı</span><div class="btn-group btn-group-sm" role="group" aria-label="Sütun sayısı" data-count></div></div>
        <label class="d-flex align-items-center gap-2 small mb-0">Sütun arası boşluk <input type="range" class="form-range fe-gap" min="0" max="120" step="4" data-gap><output data-gap-out></output></label>
      </div>
      <div class="fe-cols" data-cols></div>
      <div class="fe-panel" data-panel hidden></div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card h-100"><div class="card-body" data-bar></div></div>
    </div>
    <div class="col-lg-5">
      <div class="card mb-4"><div class="card-body" data-mark></div></div>
      <div class="card"><div class="card-body" data-colors></div></div>
    </div>
  </div>
</div>

<script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>
<script src="{{ asset('assets/js/footer-editor.js') }}?v={{ @filemtime(public_path('assets/js/footer-editor.js')) }}"></script>
<script>window.FooterEditor.init(document.getElementById('footer-editor'), @json($editor));</script>
@endsection
