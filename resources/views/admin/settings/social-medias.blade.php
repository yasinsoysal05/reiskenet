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
                    <form method="POST" action="{{ route('settings.socialmedias.update') }}">
                        @csrf
                        @method('PUT')

                        @foreach ($socialMedias as $socialMedia)
                            <div class="mb-3">
                                <label for="{{ $socialMedia->option_name }}" class="form-label text-capitalize">
                                    {{ $socialMedia->option_name }}
                                </label>
                                <input type="text" id="{{ $socialMedia->option_name }}"
                                    class="form-control @error($socialMedia->option_name) is-invalid @enderror"
                                    name="{{ $socialMedia->option_name }}"
                                    value="{{ old($socialMedia->option_name, $socialMedia->option_value) }}">
                                @error($socialMedia->option_name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach

                        <button type="submit" class="btn btn-primary">Sosyal Medya Ayarlarını Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
