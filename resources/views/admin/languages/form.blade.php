{{-- Dil ekle / düzenle --}}
@extends('layouts/layoutMaster')

@section('content')
    @php $editing = $language->exists; $field = fn ($name) => old($name, $language->{$name}); @endphp
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">{{ $editing ? $language->title.' dilini düzenle' : 'Yeni Dil' }}</h5>
        <a href="{{ route('languages.index') }}" class="btn btn-sm btn-label-secondary"><i class="ti ti-arrow-left me-1"></i>Listeye dön</a>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ $editing ? route('languages.update', $language) : route('languages.store') }}" class="card">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label" for="language_code">Dil kodu <small class="text-muted">(ISO 639-1)</small></label>
                <input id="language_code" name="language_code" class="form-control" value="{{ $field('language_code') }}" maxlength="2" placeholder="fr" @disabled($editing) {{ $editing ? '' : 'required' }}>
                @if ($editing)<small class="text-muted">Kod içeriklere bağlı olduğu için değiştirilemez.</small>@endif
            </div>
            <div class="col-md-4">
                <label class="form-label" for="title">Dilin kendi dilindeki adı <small class="text-muted">(dil seçicide)</small></label>
                <input id="title" name="title" class="form-control" value="{{ $field('title') }}" maxlength="60" placeholder="Français" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="prefix">Adres öneki</label>
                <div class="input-group"><span class="input-group-text">/</span><input id="prefix" name="prefix" class="form-control" value="{{ $field('prefix') }}" maxlength="10" placeholder="fr" required></div>
                @if ($editing && ! $language->base)<small class="text-warning">Öneki değiştirmek bu dildeki tüm adresleri değiştirir; eski adresler yenilerine kendiliğinden 301 ile yönlenir.</small>@endif
            </div>
            <div class="col-md-4">
                <label class="form-label" for="locale">Yerel ad <small class="text-muted">(paylaşım etiketleri: fr_FR)</small></label>
                <input id="locale" name="locale" class="form-control" value="{{ $field('locale') }}" maxlength="10" placeholder="fr_FR">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="flag">Bayrak kodu <small class="text-muted">(dil seçicideki rozet)</small></label>
                <input id="flag" name="flag" class="form-control" value="{{ $field('flag') }}" maxlength="10" placeholder="fr">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="order">Sıra</label>
                <input id="order" type="number" min="0" name="order" class="form-control" value="{{ $field('order') ?? 0 }}">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $language->is_active ?? true)) @disabled($language->base)>
                    @if ($language->base)<input type="hidden" name="is_active" value="1">@endif
                    <label class="form-check-label" for="is_active">Açık</label>
                </div>
            </div>
            @if ($editing && ! $language->base)
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="make_base" name="make_base" value="1">
                        <label class="form-check-label" for="make_base">Temel dil yap <small class="text-danger">(adresleri öneksiz olur, şu anki temel dil önek alır; dikkatli kullanın)</small></label>
                    </div>
                </div>
            @endif
        </div>
        <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Kaydet</button></div>
    </form>
@endsection
