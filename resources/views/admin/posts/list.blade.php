{{-- Posts --}}
@extends('layouts/layoutMaster')

@section('content')
    @php
        $isNews = $kind === 'post';
        $rp = \App\Support\PostKind::routePrefix($kind); // posts | announcements | jobs
    @endphp
    <x-modal.delete-confirm />

    <input type="hidden" id="type" value="post">
    <input type="hidden" id="order-pagination" value="{{ Request::get('page') }}">

    {{-- Page header --}}
    <div class="ya-page-header">
        <h4>
            <span class="text-muted fw-light">{{ \App\Support\PostKind::plural($kind) }} /</span>
            {{ $isNews ? __('admin.Posts') : \App\Support\PostKind::plural($kind) }}
        </h4>
        <div class="d-flex gap-2">
            <a href="{{ route($rp.'.create') }}" class="btn btn-primary btn-sm px-3">
                <i class="ti ti-plus me-1"></i>{{ __('admin.NewPost') }}
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <div class="ya-filter-card card">
        <div class="card-body py-2">
            <form method="GET" action="" class="ya-filter-form">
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
                @if($counts['other'] > 0 || $written !== 'own')
                    <select name="written" class="form-select form-select-sm ya-filter-select" style="width:auto;max-width:none" aria-label="Yazı dili" onchange="this.form.submit()">
                        <option value="">{{ \App\Support\Locales::adminName($lang) }} yazılar ({{ $counts['own'] }})</option>
                        <option value="other" @selected($written === 'other')>Başka dilde yazılanlar ({{ $counts['other'] }})</option>
                        <option value="all" @selected($written === 'all')>Tüm yazılar ({{ $counts['all'] }})</option>
                    </select>
                @endif
                @if(request('search') || request('status') || $written !== 'own')
                    <a href="{{ route($rp.'.index') }}" class="btn btn-sm btn-outline-secondary ya-filter-clear">
                        <i class="ti ti-x"></i>
                    </a>
                @endif
                <div class="ya-filter-perpage ms-auto">
                    <span class="ya-filter-hint d-none d-md-inline">{{ __('admin.PerPage') }}:</span>
                    <select name="per_page" class="form-select form-select-sm" style="width:80px" onchange="this.form.submit()">
                        <option value="20"  @selected(request('per_page','20') == '20')>20</option>
                        <option value="50"  @selected(request('per_page') == '50')>50</option>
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
                        <th>{{ __('admin.Title') }}</th>
                        <th style="width:120px">{{ __('admin.Author') }}</th>
                        <th style="width:150px">Yayın tarihi</th>
                        <th class="col-status">{{ __('admin.Status') }}</th>
                        <th class="col-meta">SEO</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody id="table-sortable">
                    @forelse($posts as $post)
                        <tr data-id="{{ $post->id }}">
                            {{-- title --}}
                            <td>
                                @can('update', $post)
                                    <a href="{{ route($rp.'.edit', ['post' => $post->id]) }}" class="ya-item-title d-block">
                                        {{ $post->title }}
                                    </a>
                                @else
                                    <span class="ya-item-title d-block">{{ $post->title }}</span>
                                @endcan
                                @if($post->otherLanguage())
                                    <span class="badge bg-label-info">{{ \App\Support\Locales::adminName($post->otherLanguage()) }}</span>
                                @endif
                            </td>

                            {{-- author --}}
                            <td class="ya-item-sub">{{ $post->user->user_name ?? '—' }}</td>

                            {{-- date --}}
                            <td>
                                <span class="ya-item-sub">{{ $post->created_at?->locale('tr')->translatedFormat('d M Y') }}</span>
                            </td>

                            {{-- status --}}
                            <td class="col-status">
                                <span class="badge {{ $post->status === 'active' ? 'bg-label-success' : 'bg-label-warning' }}">
                                    {{ $post->status === 'active' ? __('admin.Active') : __('admin.Draft') }}
                                </span>
                            </td>

                            {{-- meta --}}
                            <td class="col-meta">
                                @php $seo = $post->meta && trim((string) $post->meta->description) !== '' ? ($post->meta->title ? 'good' : 'mid') : 'none'; @endphp
                                <span class="ya-seo-dot ya-seo-dot--{{ $seo }}" title="{{ ['good' => 'SEO: başlık ve açıklama girilmiş', 'mid' => 'SEO: yalnızca açıklama girilmiş', 'none' => 'SEO: özel açıklama yok (otomatik oluşturulur)'][$seo] }}"></span>
                            </td>

                            {{-- actions --}}
                            <td class="col-actions">
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    @can('update', $post)
                                        <a href="{{ route($rp.'.edit', ['post' => $post->id]) }}"
                                            class="btn btn-sm btn-icon ya-btn-icon-sm text-primary" title="{{ __('admin.Edit') }}">
                                            <i class="ti ti-pencil"></i>
                                        </a>
                                    @endcan
                                    <div class="d-inline-block">
                                        <a href="javascript:;" class="btn btn-sm btn-icon ya-btn-icon-sm dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                            <i class="ti ti-dots-vertical text-muted"></i>
                                        </a>
                                        <ul class="dropdown-menu dropdown-menu-end m-0">
                                            <li>
                                                <a href="{{ url($post->link()) }}" target="_blank" class="dropdown-item">
                                                    <i class="ti ti-external-link me-2"></i>Sitede gör
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider m-0"></li>
                                            <li>
                                                @can('archive', $post)
                                                    <form method="POST" action="{{ route($rp.'.destroy', ['post' => $post->id]) }}">
                                                        @method('DELETE') @csrf
                                                        <button class="dropdown-item text-danger delete-record">
                                                            <i class="ti ti-trash me-2"></i>{{ __('admin.Delete') }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <button class="dropdown-item text-danger disabled" disabled>
                                                        <i class="ti ti-trash me-2"></i>{{ __('admin.Delete') }}
                                                    </button>
                                                @endcan
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="ya-empty">
                                    <i class="ti ti-news ya-empty-icon"></i>
                                    <p>{{ __('admin.NoPostsFound') }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
            <small class="text-muted">
                {{ $posts->total() }} kayıt
                @if($posts->lastPage() > 1) — Sayfa {{ $posts->currentPage() }} / {{ $posts->lastPage() }} @endif
            </small>
            @if($posts->hasPages()) {{ $posts->links() }} @endif
        </div>
    </div>
@endsection
