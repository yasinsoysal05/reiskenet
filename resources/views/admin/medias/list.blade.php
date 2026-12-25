{{-- Medya Kütüphanesi — modern yönetici (blok editörü seçicisiyle aynı tasarım dili) --}}
@extends('layouts/layoutMaster')

@section('title', __('admin.Media'))

@section('page-style')
    <link rel="stylesheet" href="{{ asset('assets/css/block-editor.css') }}?v={{ @filemtime(public_path('assets/css/block-editor.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/be-media.css') }}?v={{ @filemtime(public_path('assets/css/be-media.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-medias.css') }}?v={{ @filemtime(public_path('assets/css/admin-medias.css')) }}">
@endsection

@section('content')
    <div class="be-ui ya-media" id="media-manager"
        data-list-url="{{ route('admin.blocks.media') }}"
        data-upload-url="{{ url('admin/medias/create-ajax') }}"
        data-update-base="{{ url('admin/blocks/media') }}"
        data-delete-base="{{ url('admin/media/delete') }}"
        data-delete-multi-url="{{ route('admin.media.deleteMultiple') }}"
        data-download-base="{{ url('admin/media/download') }}">

        <div class="ya-media-head">
            <div class="ya-media-head-text">
                <h4>{{ __('admin.Media') }}</h4>
                <p>{{ __('Görseller, videolar ve belgeler tek yerde. Bir dosyaya tıklayarak alt metnini düzenleyin.') }}</p>
            </div>
            <div class="ya-media-tools">
                <label class="ya-media-search">
                    <i class="ti ti-search"></i>
                    <input type="search" id="media-search" placeholder="{{ __('Ara… (başlık, dosya adı, alt metin)') }}" autocomplete="off">
                </label>
                <select id="media-sort" class="form-select">
                    <option value="new">{{ __('En yeni') }}</option>
                    <option value="old">{{ __('En eski') }}</option>
                    <option value="name">{{ __('İsme göre') }}</option>
                </select>
                <button type="button" class="btn btn-primary" id="media-upload-btn"><i class="ti ti-upload me-1"></i>{{ __('Yükle') }}</button>
            </div>
        </div>

        <div class="ya-media-filters" id="media-filters" role="group" aria-label="{{ __('Tür') }}">
            <button type="button" class="ya-chip is-on" data-kind="image">{{ __('Görseller') }}</button>
            <button type="button" class="ya-chip" data-kind="video">{{ __('Videolar') }}</button>
            <button type="button" class="ya-chip" data-kind="audio">{{ __('Ses') }}</button>
            <button type="button" class="ya-chip" data-kind="file">{{ __('Belgeler') }}</button>
        </div>

        <div class="ya-media-body">
            <div class="ya-media-main" id="media-main">
                <div class="be-pk-grid" id="media-grid"></div>
                <div class="be-pk-empty" id="media-empty" hidden>
                    <i class="ti ti-photo-off"></i>
                    <strong>{{ __('Bu türde dosya yok') }}</strong>
                    <span>{{ __('Yukarıdan dosya yükleyin ya da başka bir tür seçin.') }}</span>
                </div>
                <div class="be-pk-status" id="media-status"></div>
                <div class="be-pk-sentinel" id="media-sentinel"></div>
                <div class="ya-media-dropshade"><i class="ti ti-upload"></i><span>{{ __('Yüklemek için bırakın') }}</span></div>
            </div>

            <aside class="ya-media-drawer" id="media-drawer" aria-live="polite"></aside>
        </div>

        <div class="ya-media-bulk" id="media-bulk" hidden>
            <span id="media-bulk-count">0 {{ __('seçili') }}</span>
            <div class="ya-media-bulk-actions">
                <button type="button" class="btn btn-sm btn-label-secondary" id="media-bulk-clear">{{ __('Vazgeç') }}</button>
                <button type="button" class="btn btn-sm btn-danger" id="media-bulk-delete"><i class="ti ti-trash me-1"></i>{{ __('Sil') }}</button>
            </div>
        </div>

        <input type="file" id="media-file-input" accept="image/*,video/*,audio/*,application/pdf" multiple hidden>
    </div>
@endsection

@section('page-script')
    <script src="{{ asset('assets/js/admin-medias.js') }}?v={{ @filemtime(public_path('assets/js/admin-medias.js')) }}"></script>
@endsection
