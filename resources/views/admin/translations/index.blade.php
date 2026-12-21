{{-- Ayarlar › Dil Metinleri --}}
@extends('layouts/layoutMaster')

@section('content')
    @php use App\Support\Locales; $base = Locales::base(); @endphp
    <div class="ya-page-header">
        <h4><span class="text-muted fw-light">Ayarlar /</span> Dil Metinleri</h4>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('translations.scan') }}">@csrf<button class="btn btn-label-secondary btn-sm px-3"><i class="ti ti-refresh me-1"></i>Şablonları tara</button></form>
            <a href="{{ route('languages.index') }}" class="btn btn-label-secondary btn-sm px-3"><i class="ti ti-world me-1"></i>Diller</a>
        </div>
    </div>

    <div class="alert alert-info small mb-3">
        Sitenin sabit metinleri (butonlar, form etiketleri, uyarılar, menü başlıkları). İlk sütun şablondaki Türkçe metindir.
        Bir dilin karşılığı boş bırakılırsa Türkçe metin gösterilir. {{ Locales::adminName($base) }} sütununa yazarsanız Türkçe metin de değişir.
        <code>:count</code>, <code>:n</code>, <code>:link</code> gibi yer tutucuları çeviride aynen bırakın.
    </div>

    <div class="ya-filter-card card">
        <div class="card-body py-2">
            <form method="GET" action="" class="ya-filter-form">
                <div class="ya-search-box">
                    <i class="ti ti-search"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Metin ara…" class="form-control form-control-sm">
                </div>
                <select name="filter" class="form-select form-select-sm ya-filter-select" onchange="this.form.submit()">
                    <option value="">Tüm metinler</option>
                    <option value="missing" @selected(request('filter') === 'missing')>Çevirisi eksik olanlar</option>
                </select>
                <button class="btn btn-sm btn-primary">Ara</button>
                <span class="ms-auto small text-muted">{{ $rows->total() }} / {{ $total }} metin</span>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('translations.update') }}" class="ya-list-card card">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th style="min-width:240px">Metin (anahtar)</th>
                        @foreach ($codes as $code)
                            <th style="min-width:220px">{{ Locales::adminName($code) }} @if ($code === $base)<small class="text-muted fw-normal">(isteğe bağlı)</small>@endif</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        <tr>
                            <td class="small" style="white-space:pre-wrap">{{ $row['key'] }}<input type="hidden" name="rows[{{ $i }}][key]" value="{{ $row['key'] }}"></td>
                            @foreach ($codes as $code)
                                @php $value = $row['values'][$code] ?? ''; $long = mb_strlen($row['key']) > 70; @endphp
                                <td>
                                    @if ($long)
                                        <textarea name="rows[{{ $i }}][values][{{ $code }}]" rows="2" class="form-control form-control-sm {{ $value === '' && $code !== $base ? 'border-warning' : '' }}" placeholder="{{ $code === $base ? $row['key'] : '' }}">{{ $value }}</textarea>
                                    @else
                                        <input type="text" name="rows[{{ $i }}][values][{{ $code }}]" value="{{ $value }}" class="form-control form-control-sm {{ $value === '' && $code !== $base ? 'border-warning' : '' }}" placeholder="{{ $code === $base ? $row['key'] : '' }}">
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($codes) + 1 }}" class="text-center text-muted py-4">Metin bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>{{ $rows->links() }}</div>
            <button class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Bu sayfayı kaydet</button>
        </div>
    </form>
@endsection
