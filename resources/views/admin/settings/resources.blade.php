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
                    <form method="POST" action="{{ route('settings.resources.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="gtag" class="form-label">Google Etiket Kimliği (Tag ID)</label>
                            <input id="gtag" type="text" class="form-control @error('gtag') is-invalid @enderror"
                                name="gtag" value="{{ old('gtag', $siteGtag->option_value ?? '') }}">
                            @error('gtag')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="import_js" class="form-label">Özel JavaScript</label>
                            <textarea id="import_js" class="form-control @error('import_js') is-invalid @enderror"
                                name="import_js" rows="5">{{ old('import_js', $importJs->option_value ?? '') }}</textarea>
                            @error('import_js')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="import_css" class="form-label">Özel CSS</label>
                            <textarea id="import_css" class="form-control @error('import_css') is-invalid @enderror"
                                name="import_css" rows="5">{{ old('import_css', $import_css->option_value ?? '') }}</textarea>
                            @error('import_css')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-primary">Entegrasyonları Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
