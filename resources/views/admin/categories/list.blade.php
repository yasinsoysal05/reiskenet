{{-- Categories --}}
@extends('layouts/layoutMaster')

@section('content')
    <x-modal.delete-confirm />

    <input type="hidden" id="type" value="category">
    <input type="hidden" id="order-pagination" value="{{ Request::get('page') }}">

    {{-- Page header --}}
    <div class="ya-page-header">
        <h4>
            {{ $type === 'post_category' ? __('admin.PostCategoryList') : __('admin.CategoryList') }}
        </h4>
        <a href="{{ route('categories.create', ['type' => $type]) }}" class="btn btn-primary btn-sm px-3">
            <i class="ti ti-plus me-1"></i>{{ $type === 'post_category' ? __('admin.NewPostCategory') : __('admin.NewCategory') }}
        </a>
    </div>

    {{-- Filter --}}
    <div class="ya-filter-card card">
        <div class="card-body py-2">
            <form method="GET" action="" class="ya-filter-form">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="ya-search-box">
                    <i class="ti ti-search"></i>
                    <input type="search" name="search" value="{{ request('search') }}"
                        placeholder="{{ __('admin.Search') ?? 'Ara…' }}"
                        class="form-control form-control-sm"
                        oninput="clearTimeout(this._t);this._t=setTimeout(()=>this.form.submit(),500)">
                </div>
                <select name="status" class="form-select form-select-sm ya-filter-select" onchange="this.form.submit()">
                    <option value="">{{ __('admin.AllStatuses') ?? 'Tüm Durumlar' }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('admin.Active') }}</option>
                    <option value="draft"  @selected(request('status') === 'draft')>{{ __('admin.Draft') }}</option>
                </select>
                @if(request('search') || request('status'))
                    <a href="{{ route('categories.index', ['type' => $type]) }}" class="btn btn-sm btn-outline-secondary ya-filter-clear">
                        <i class="ti ti-x"></i>
                    </a>
                @endif
                <div class="ya-filter-perpage ms-auto">
                    <span class="ya-filter-hint d-none d-md-inline">{{ __('admin.PerPage') }}:</span>
                    <select name="per_page" class="form-select form-select-sm" style="width:80px" onchange="this.form.submit()">
                        <option value="7"   @selected(request('per_page','7') == '7')>7</option>
                        <option value="100" @selected(request('per_page') == '100')>100</option>
                        <option value="all" @selected(request('per_page') == 'all')>{{ __('admin.PerPageAll') }}</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    {{-- Table card --}}
    <div class="ya-list-card card">
        <div class="table-responsive">
            <table class="ya-tbl">
                <thead>
                    <tr>
                        <th style="width:28px"></th>
                        <th>{{ __('admin.Title') }}</th>
                        <th style="width:110px">Yazı sayısı</th>
                        <th style="width:100px">{{ __('admin.Author') }}</th>
                        <th class="col-status">{{ __('admin.Status') }}</th>
                        <th class="col-meta">Meta</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody class="tbody-{{ $type }} ui-sortable" id="table-sortable-cat-{{ $type }}">
                    @forelse($categories as $category)
                        @include('admin.categories._tableRow', ['category' => $category, 'type' => $type])
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="ya-empty">
                                    <i class="ti ti-folder ya-empty-icon"></i>
                                    <p>{{ __('admin.NoCategoriesFound') ?? 'Kategori bulunamadı.' }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
            <small class="text-muted">
                {{ $categories->total() }} kayıt
                @if($categories->lastPage() > 1) — Sayfa {{ $categories->currentPage() }} / {{ $categories->lastPage() }} @endif
            </small>
            @if($categories->hasPages()) {{ $categories->links() }} @endif
        </div>
    </div>
@endsection
