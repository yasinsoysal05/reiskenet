@extends('layouts/layoutMaster')

@section('content')
    @php
        $codes = \App\Support\Locales::all();
        $fields = \App\Support\Site::FOOTER;
        // Hatalı alanın dili açık gelsin.
        $active = collect($codes)->first(fn ($code) => collect($fields)->keys()->contains(fn ($name) => $errors->has($name.'_'.$code))) ?? $codes[0];
    @endphp
    <div class="row">
        <div class="col-lg-3">
            @include('admin.settings.partials.navigation')
        </div>
        <div class="col-lg-9">
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="mb-1">{{ $settingsPageTitle }}</h4>
                    <p class="text-muted mb-0">{{ $settingsPageDescription }}</p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="{{ route('settings.footer.update') }}">
                        @csrf
                        @method('PUT')

                        <ul class="nav nav-tabs mb-3" role="tablist">
                            @foreach ($codes as $code)
                                <li class="nav-item" role="presentation">
                                    <button type="button" class="nav-link {{ $code === $active ? 'active' : '' }}" role="tab" data-bs-toggle="tab" data-bs-target="#footer-{{ $code }}"
                                        aria-controls="footer-{{ $code }}" aria-selected="{{ $code === $active ? 'true' : 'false' }}">{{ \App\Support\Locales::adminName($code) }}</button>
                                </li>
                            @endforeach
                        </ul>

                        <div class="tab-content p-0 shadow-none">
                            @foreach ($codes as $code)
                                <div class="tab-pane {{ $code === $active ? 'show active' : '' }}" id="footer-{{ $code }}" role="tabpanel">
                                    @foreach ($fields as $name => [$label, , $fieldType, $max, $help])
                                        @php
                                            $key = $name.'_'.$code;
                                            $value = old($key, \App\Support\Site::footer($name, $code));
                                            $default = \App\Support\Site::footerDefault($name, $code);
                                        @endphp
                                        <div class="mb-3">
                                            <label for="{{ $key }}" class="form-label">{{ $label }}</label>
                                            @if ($fieldType === 'textarea')
                                                <textarea id="{{ $key }}" class="form-control @error($key) is-invalid @enderror" name="{{ $key }}" rows="3" maxlength="{{ $max }}" placeholder="{{ $default }}">{{ $value }}</textarea>
                                            @else
                                                <input id="{{ $key }}" type="text" class="form-control @error($key) is-invalid @enderror" name="{{ $key }}" maxlength="{{ $max }}" value="{{ $value }}" placeholder="{{ $default }}">
                                            @endif
                                            @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            @if ($help !== '')<div class="form-text">{{ $help }}</div>@endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>

                        <p class="text-muted small">Boş bırakılan alanda varsayılan metin görünür.</p>
                        <button type="submit" class="btn btn-primary">Kaydet</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="mb-2">Footer bağlantıları</h5>
                    <ul class="mb-0">
                        <li>Kurumsal sütunu: <a href="{{ route('menus.index', ['konum' => 'footer']) }}">Menüler › Footer — Kurumsal sütunu</a></li>
                        <li>Alt satır (KVKK, çerez politikası): <a href="{{ route('menus.index', ['konum' => 'legal']) }}">Menüler › Footer — alt satır</a></li>
                        <li>Ürünler sütunu <a href="{{ route('product-categories.index') }}">ürün kategorileri</a> ve ürünlerden kendiliğinden oluşur.</li>
                        <li>Sosyal medya ikonları: <a href="{{ route('settings.socialmedias.edit') }}">Ayarlar › Sosyal Medya</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
