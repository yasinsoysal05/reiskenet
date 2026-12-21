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
                    <form method="POST" action="{{ route('settings.seo.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="default_meta_title" class="form-label">Varsayılan Meta Başlığı</label>
                            <input id="default_meta_title" type="text" class="form-control @error('default_meta_title') is-invalid @enderror"
                                name="default_meta_title" value="{{ old('default_meta_title', $defaultMetaTitle->option_value ?? '') }}">
                            @error('default_meta_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="default_meta_description" class="form-label">Varsayılan Meta Açıklaması</label>
                            <textarea id="default_meta_description" class="form-control @error('default_meta_description') is-invalid @enderror"
                                name="default_meta_description" rows="4">{{ old('default_meta_description', $defaultMetaDescription->option_value ?? '') }}</textarea>
                            @error('default_meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="default_meta_keywords" class="form-label">Varsayılan Meta Anahtar Kelimeleri</label>
                            <input id="default_meta_keywords" type="text" class="form-control @error('default_meta_keywords') is-invalid @enderror"
                                name="default_meta_keywords" value="{{ old('default_meta_keywords', $defaultMetaKeywords->option_value ?? '') }}">
                            @error('default_meta_keywords')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="default_meta_image" class="form-label">Varsayılan Meta Görsel URL'si</label>
                            <input id="default_meta_image" type="text" class="form-control @error('default_meta_image') is-invalid @enderror"
                                name="default_meta_image" value="{{ old('default_meta_image', $defaultMetaImage->option_value ?? '') }}">
                            @error('default_meta_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-primary">SEO Ayarlarını Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
