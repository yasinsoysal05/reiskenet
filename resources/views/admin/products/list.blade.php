{{-- Ürünler --}}
@extends('layouts/layoutMaster')

@section('content')
    @php $lang = \App\Support\Locales::admin(); @endphp
    <div class="ya-page-header">
        <h4><span class="text-muted fw-light">Ürünler /</span> Ürün Listesi <small class="text-muted fs-6">({{ \App\Support\Locales::adminName($lang) }})</small></h4>
        <div class="d-flex gap-2">
            <a href="{{ route('product-categories.index') }}" class="btn btn-label-secondary btn-sm px-3"><i class="ti ti-category me-1"></i>Kategoriler</a>
            <a href="{{ route('products.create', ['category' => request('category')]) }}" class="btn btn-primary btn-sm px-3"><i class="ti ti-plus me-1"></i>Yeni Ürün</a>
        </div>
    </div>

    <div class="ya-filter-card card">
        <div class="card-body py-2">
            <form method="GET" action="" class="ya-filter-form">
                <div class="ya-search-box">
                    <i class="ti ti-search"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Ara…" class="form-control form-control-sm"
                        oninput="clearTimeout(this._t);this._t=setTimeout(()=>this.form.submit(),500)">
                </div>
                <select name="category" class="form-select form-select-sm ya-filter-select" onchange="this.form.submit()">
                    <option value="">Tüm kategoriler</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->title }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm ya-filter-select" onchange="this.form.submit()">
                    <option value="">Tüm durumlar</option>
                    <option value="active" @selected(request('status') === 'active')>Yayında</option>
                    <option value="draft" @selected(request('status') === 'draft')>Taslak</option>
                </select>
                @if (request('search') || request('status') || request('category'))
                    <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-secondary ya-filter-clear"><i class="ti ti-x"></i></a>
                @endif
            </form>
        </div>
    </div>

    <div class="ya-list-card card">
        <div class="table-responsive">
            <table class="ya-tbl">
                <thead>
                    <tr>
                        <th style="width:72px"></th>
                        <th>Ürün</th>
                        <th style="width:220px">Kategori</th>
                        <th style="width:70px">Sıra</th>
                        <th class="col-status">Durum</th>
                        <th class="col-meta">SEO</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>@if ($cover = $product->coverUrl())<img src="{{ $cover }}" alt="" style="width:56px;height:40px;object-fit:contain;background:#f4f4f6;border-radius:6px">@endif</td>
                            <td>
                                @can('update', $product)
                                    <a href="{{ route('products.edit', $product) }}" class="ya-item-title d-block">{{ $product->title }}</a>
                                @else
                                    <span class="ya-item-title d-block">{{ $product->title }}</span>
                                @endcan
                                <small class="text-muted">{{ $product->url() }}</small>
                            </td>
                            <td class="ya-item-sub">{{ $product->category?->title ?? '—' }}</td>
                            <td class="ya-item-sub">{{ $product->order }}</td>
                            <td class="col-status"><span class="badge {{ $product->status === 'active' ? 'bg-label-success' : 'bg-label-warning' }}">{{ $product->status === 'active' ? 'Yayında' : 'Taslak' }}</span></td>
                            <td class="col-meta">
                                @php $seo = trim((string) $product->meta_description) !== '' ? (trim((string) $product->meta_title) !== '' ? 'good' : 'mid') : 'none'; @endphp
                                <span class="ya-seo-dot ya-seo-dot--{{ $seo }}" title="{{ ['good' => 'SEO: başlık ve açıklama girilmiş', 'mid' => 'SEO: yalnızca açıklama girilmiş', 'none' => 'SEO: özel açıklama yok (özetten oluşturulur)'][$seo] }}"></span>
                            </td>
                            <td class="col-actions">
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    @can('update', $product)
                                        <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-icon ya-btn-icon-sm text-primary" title="Düzenle"><i class="ti ti-pencil"></i></a>
                                    @endcan
                                    <div class="d-inline-block">
                                        <a href="javascript:;" class="btn btn-sm btn-icon ya-btn-icon-sm dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical text-muted"></i></a>
                                        <ul class="dropdown-menu dropdown-menu-end m-0">
                                            <li><a href="{{ $product->url() }}" target="_blank" class="dropdown-item"><i class="ti ti-external-link me-2"></i>Sitede gör</a></li>
                                            <li>
                                                <form method="POST" action="{{ route('products.duplicate', $product) }}">@csrf
                                                    <button class="dropdown-item"><i class="ti ti-copy me-2"></i>Kopyala</button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider m-0"></li>
                                            <li>
                                                @can('archive', $product)
                                                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Ürün çöp kutusuna taşınsın mı?')">
                                                        @method('DELETE') @csrf
                                                        <button class="dropdown-item text-danger"><i class="ti ti-trash me-2"></i>Sil</button>
                                                    </form>
                                                @endcan
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="ya-empty"><i class="ti ti-package ya-empty-icon"></i><p>Bu dilde henüz ürün yok.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer"><small class="text-muted">{{ $products->count() }} ürün · Sıra numarası küçük olan önce gösterilir.</small></div>
    </div>
@endsection
