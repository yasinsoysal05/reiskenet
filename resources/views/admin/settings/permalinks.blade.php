@extends('layouts/layoutMaster')

@section('content')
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

            <div class="card">
                <div class="card-body">
                    <div class="alert alert-warning small mb-4">
                        Ön eki değiştirmek o modüldeki tüm adresleri değiştirir. Blogda eski adresler yenilerine kendiliğinden yönlenir, menü, footer ve sayfa içi
                        bağlantılar güncellenir. Ürün ve kategori adreslerinde bunları sizin yapmanız gerekir: <a href="{{ route('redirects') }}">Yönlendirmeler</a>'den 301 ekleyin, bağlantıları güncelleyin.
                    </div>
                    <form method="POST" action="{{ route('settings.permalinks.update') }}">
                        @csrf
                        @method('PUT')

                        @foreach ($groups as $group)
                            <div class="mb-3">
                                <label for="permalink-{{ $group['key'] }}" class="form-label">{{ $group['title'] }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ url('/') }}/</span>
                                    <input id="permalink-{{ $group['key'] }}" type="text"
                                        class="form-control @error($group['key']) is-invalid @enderror"
                                        name="{{ $group['key'] }}"
                                        value="{{ old($group['key'], $group['label']) }}" @if ($group['key'] !== 'product_category') required @endif>
                                    @error($group['key'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-text">Ör. <code>{{ str_replace('{önek}', $group['label'], $group['example']) }}</code></div>
                            </div>
                        @endforeach

                        <button type="submit" class="btn btn-primary">Kalıcı Bağlantı Ayarlarını Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
