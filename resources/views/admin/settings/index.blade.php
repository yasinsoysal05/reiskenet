@extends('layouts/layoutMaster')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="mb-1">{{ $settingsPageTitle }}</h4>
                    <p class="text-muted mb-0">{{ $settingsPageDescription }}</p>
                </div>
            </div>
                                        </div>
                                    </div>

    <div class="row g-4">
        @foreach ($settingsPages as $settingsPage)
            <div class="col-md-6 col-xl-4">
                <a href="{{ route($settingsPage['route']) }}" class="text-decoration-none">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title mb-2">{{ $settingsPage['title'] }}</h5>
                            <p class="text-muted mb-0">{{ $settingsPage['description'] ?? 'Bu ayar grubunu ac ve duzenle.' }}</p>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
