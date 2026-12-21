{{-- Ürün kategorileri --}}
@extends('layouts/layoutMaster')

@section('content')
    <div class="ya-page-header">
        <h4><span class="text-muted fw-light">Ürünler /</span> Kategoriler <small class="text-muted fs-6">({{ \App\Support\Locales::adminName(\App\Support\Locales::admin()) }})</small></h4>
        <div class="d-flex gap-2">
            <a href="{{ route('products.index') }}" class="btn btn-label-secondary btn-sm px-3"><i class="ti ti-package me-1"></i>Ürünler</a>
            <a href="{{ route('product-categories.create') }}" class="btn btn-primary btn-sm px-3"><i class="ti ti-plus me-1"></i>Yeni Kategori</a>
        </div>
    </div>

    <div class="ya-list-card card">
        <div class="table-responsive">
            <table class="ya-tbl">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th style="width:110px">Ürün sayısı</th>
                        <th style="width:70px">Sıra</th>
                        <th class="col-status">Durum</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <a href="{{ route('product-categories.edit', $category) }}" class="ya-item-title d-block">{{ $category->title }}</a>
                                <small class="text-muted">{{ $category->url() }}</small>
                            </td>
                            <td><a href="{{ route('products.index', ['category' => $category->id]) }}">{{ $category->products_count }} ürün</a></td>
                            <td class="ya-item-sub">{{ $category->order }}</td>
                            <td class="col-status"><span class="badge {{ $category->status === 'active' ? 'bg-label-success' : 'bg-label-warning' }}">{{ $category->status === 'active' ? 'Yayında' : 'Taslak' }}</span></td>
                            <td class="col-actions">
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    <a href="{{ route('product-categories.edit', $category) }}" class="btn btn-sm btn-icon ya-btn-icon-sm text-primary" title="Düzenle"><i class="ti ti-pencil"></i></a>
                                    <a href="{{ $category->url() }}" target="_blank" class="btn btn-sm btn-icon ya-btn-icon-sm" title="Sitede gör"><i class="ti ti-external-link"></i></a>
                                    @can('archive', $category)
                                        <form method="POST" action="{{ route('product-categories.destroy', $category) }}" onsubmit="return confirm('Kategori çöp kutusuna taşınsın mı?')">
                                            @method('DELETE') @csrf
                                            <button class="btn btn-sm btn-icon ya-btn-icon-sm text-danger" title="Sil"><i class="ti ti-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="ya-empty"><i class="ti ti-category ya-empty-icon"></i><p>Bu dilde henüz kategori yok.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
