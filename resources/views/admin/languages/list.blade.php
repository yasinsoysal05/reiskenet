{{-- Ayarlar › Diller --}}
@extends('layouts/layoutMaster')

@section('content')
    <div class="ya-page-header">
        <h4><span class="text-muted fw-light">Ayarlar /</span> Diller</h4>
        <div class="d-flex gap-2">
            <a href="{{ route('translations.index') }}" class="btn btn-label-secondary btn-sm px-3"><i class="ti ti-language me-1"></i>Dil Metinleri</a>
            <a href="{{ route('languages.create') }}" class="btn btn-primary btn-sm px-3"><i class="ti ti-plus me-1"></i>Yeni Dil</a>
        </div>
    </div>

    <div class="alert alert-info small">
        Temel dilin adresleri öneksizdir (<code>/urunler</code>); diğer diller kendi önekiyle yayınlanır (<code>/en/products</code>).
        Bir dilin sitede görünmesi için o dilde <b>ana sayfanın</b> yayında olması gerekir. İçerikleri sayfa, ürün ve blog düzenleme
        ekranlarındaki dil çubuğundan ("… sürümünü oluştur"), sabit arayüz metinlerini <a href="{{ route('translations.index') }}">Dil Metinleri</a> ekranından çevirin.
    </div>

    <div class="ya-list-card card">
        <div class="table-responsive">
            <table class="ya-tbl">
                <thead>
                    <tr>
                        <th>Dil</th>
                        <th style="width:90px">Kod</th>
                        <th style="width:140px">Adres öneki</th>
                        <th style="width:110px">Sayfa</th>
                        <th style="width:70px">Sıra</th>
                        <th class="col-status">Durum</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($languages as $language)
                        <tr>
                            <td>
                                <a href="{{ route('languages.edit', $language) }}" class="ya-item-title">{{ $language->title }}</a>
                                <small class="text-muted ms-1">{{ \App\Support\Locales::ADMIN_NAMES[$language->language_code] ?? '' }}</small>
                                @if ($language->base)<span class="badge bg-label-primary ms-1">Temel dil</span>@endif
                            </td>
                            <td><code>{{ $language->language_code }}</code></td>
                            <td>@if ($language->base)<span class="text-muted">— (öneksiz)</span>@else<code>/{{ $language->prefix ?: $language->language_code }}</code>@endif</td>
                            <td class="ya-item-sub">{{ $pageCounts[$language->language_code] ?? 0 }}</td>
                            <td class="ya-item-sub">{{ $language->order }}</td>
                            <td class="col-status"><span class="badge {{ $language->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $language->is_active ? 'Açık' : 'Kapalı' }}</span></td>
                            <td class="col-actions">
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    <a href="{{ route('languages.edit', $language) }}" class="btn btn-sm btn-icon ya-btn-icon-sm text-primary" title="Düzenle"><i class="ti ti-pencil"></i></a>
                                    @unless ($language->base)
                                        <form method="POST" action="{{ route('languages.destroy', $language) }}" onsubmit="return confirm('Dil silinsin mi?')">
                                            @method('DELETE') @csrf
                                            <button class="btn btn-sm btn-icon ya-btn-icon-sm text-danger" title="Sil"><i class="ti ti-trash"></i></button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
