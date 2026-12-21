{{-- Sayfalar: açılır-kapanır ağaç --}}
@extends('layouts/layoutMaster')

@section('title', 'Sayfalar')

@section('page-style')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-pages.css') }}?v={{ @filemtime(public_path('assets/css/admin-pages.css')) }}">
@endsection

@section('vendor-script')
    <script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>
@endsection

@section('page-script')
    <script src="{{ asset('assets/js/admin-pages-tree.js') }}?v={{ @filemtime(public_path('assets/js/admin-pages-tree.js')) }}"></script>
@endsection

@section('content')
    <div id="pgApp" class="pg"
        data-lang="{{ $lang }}"
        data-url-status="{{ url('admin/pages/__ID__/status') }}"
        data-url-delete="{{ url('admin/pages/__ID__') }}"
        data-url-reorder="{{ route('pages.reorder') }}"
        data-url-bulk="{{ route('pages.bulk') }}">

        {{-- Başlık --}}
        <div class="pg-head">
            <div>
                <h4 class="pg-h">Sayfalar</h4>
                <p class="pg-sub">
                    <span class="pg-flag">{{ strtoupper($lang) }}</span>
                    {{ \App\Support\Locales::adminName($lang) }} içeriği · sayfa sırası menülerdeki ve kenar menüdeki sırayı belirler
                </p>
            </div>
            @if ($canCreate)
                @php
                    // Özel tipler (ana sayfa, liste sayfaları) dil başına bir tanedir: yalnızca o dilde eksik olanlar sunulur.
                    $specialTypes = collect(\App\Http\Controllers\Admin\AdminPageController::TYPES)
                        ->except('standard')
                        ->reject(fn ($type, $key) => \App\Models\Page::where('type', $key)->where('language_code', $lang)->exists());
                @endphp
                <div class="d-flex gap-2">
                    @if ($specialTypes->isNotEmpty())
                        <div class="dropdown">
                            <button class="btn btn-label-secondary dropdown-toggle" data-bs-toggle="dropdown" type="button">Özel sayfa</button>
                            <ul class="dropdown-menu dropdown-menu-end pg-newmenu">
                                @foreach ($specialTypes as $key => [$label, $description])
                                    <li><a class="dropdown-item" href="{{ route('pages.create', ['type' => $key]) }}"><span class="fw-semibold d-block">{{ $label }}</span><small class="text-muted">{{ $description }}</small></a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <a class="btn btn-primary" href="{{ route('pages.create', ['type' => 'standard']) }}"><i class="ti ti-plus me-1"></i>Yeni sayfa</a>
                </div>
            @endif
        </div>

        {{-- Araç çubuğu --}}
        <div class="pg-card pg-toolbar">
            <div class="pg-search">
                <i class="ti ti-search"></i>
                <input type="search" id="pgSearch" class="form-control" placeholder="Başlık veya adres ara…  ( / )" autocomplete="off" spellcheck="false">
                <kbd class="pg-kbd">/</kbd>
            </div>
            <div class="pg-filters" role="tablist" aria-label="Duruma göre süz">
                <button type="button" class="pg-filter is-active" data-filter="all" role="tab">Tümü <b id="cntAll">{{ $stats['total'] }}</b></button>
                <button type="button" class="pg-filter" data-filter="active" role="tab">Yayında <b id="cntActive">{{ $stats['active'] }}</b></button>
                <button type="button" class="pg-filter" data-filter="draft" role="tab">Taslak <b id="cntDraft">{{ $stats['draft'] }}</b></button>
                <button type="button" class="pg-filter pg-filter--warn" data-filter="empty" role="tab" @if ($stats['empty'] === 0) hidden @endif>İçeriği boş <b id="cntEmpty">{{ $stats['empty'] }}</b></button>
            </div>
            <div class="pg-tools">
                <button type="button" class="pg-btn pg-btn--text" id="pgExpand" title="Tüm dalları aç"><i class="ti ti-arrows-diagonal"></i><span>Aç</span></button>
                <button type="button" class="pg-btn pg-btn--text" id="pgCollapse" title="Tüm dalları kapat"><i class="ti ti-arrows-diagonal-minimize-2"></i><span>Kapat</span></button>
            </div>
        </div>

        {{-- Toplu işlem çubuğu --}}
        <div class="pg-bulk" id="pgBulk" hidden>
            <span class="pg-bulk__count"><b id="pgBulkN">0</b> sayfa seçildi</span>
            <div class="pg-bulk__actions">
                <button type="button" class="btn btn-sm btn-label-success" data-bulk="publish"><i class="ti ti-eye me-1"></i>Yayınla</button>
                <button type="button" class="btn btn-sm btn-label-warning" data-bulk="draft"><i class="ti ti-eye-off me-1"></i>Taslağa al</button>
                <button type="button" class="btn btn-sm btn-label-danger" data-bulk="delete"><i class="ti ti-trash me-1"></i>Sil</button>
                <button type="button" class="btn btn-sm btn-text-secondary" id="pgBulkClear">Seçimi temizle</button>
            </div>
        </div>

        {{-- Ağaç --}}
        <div class="pg-card pg-treecard">
            <div class="pg-cols" aria-hidden="true">
                <span class="pg-pick"><input type="checkbox" class="form-check-input" id="pgPickAll" aria-label="Görünen sayfaların tümünü seç"></span>
                <span class="pg-colhead pg-colhead--main">Sayfa</span>
                <span class="pg-colhead pg-colhead--langs">Diller</span>
                <span class="pg-colhead pg-colhead--seo">SEO</span>
                <span class="pg-colhead pg-colhead--status">Durum</span>
                <span class="pg-colhead pg-colhead--updated">Güncelleme</span>
                <span class="pg-colhead pg-colhead--actions"></span>
            </div>

            <ul class="pg-tree" id="pgTree" data-parent="0">
                @foreach ($tree as $node)
                    @include('admin.pages._node', ['n' => $node, 'parent' => 0])
                @endforeach
            </ul>

            <div class="pg-empty" id="pgEmpty" hidden>
                <i class="ti ti-file-search"></i>
                <p>Bu süzgece uyan sayfa yok.</p>
                <button type="button" class="btn btn-sm btn-label-primary" id="pgReset">Aramayı ve süzgeci temizle</button>
            </div>
            @if (empty($tree))
                <div class="pg-empty">
                    <i class="ti ti-files"></i>
                    <p>Bu dilde henüz sayfa yok.</p>
                </div>
            @endif

            <div class="pg-foot">
                <span id="pgSummary">{{ $stats['total'] }} sayfa</span>
                <span class="pg-hint d-none d-md-inline"><i class="ti ti-grip-vertical"></i> Aynı üst sayfanın altındaki sayfaları sürükleyerek sıralayabilirsiniz.</span>
            </div>
        </div>
    </div>

    {{-- Silme onayı --}}
    <div class="modal fade" id="pgDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="pg-modal-ico"><i class="ti ti-trash"></i></div>
                    <h5 class="mb-2" id="pgDeleteTitle">Sayfa silinsin mi?</h5>
                    <p class="text-muted mb-0" id="pgDeleteText"></p>
                </div>
                <div class="modal-footer justify-content-center border-0 pt-0 pb-4 gap-2">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="button" class="btn btn-danger" id="pgDeleteOk">Evet, sil</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Hızlı işlemler için gizli form (çoğalt, dil sürümü oluştur) --}}
    <form method="POST" id="pgPostForm" hidden>@csrf</form>
    <div class="pg-toasts" id="pgToasts" aria-live="polite"></div>
@endsection
