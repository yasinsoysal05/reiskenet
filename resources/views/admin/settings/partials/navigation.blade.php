<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Ayarlar</h5>
    </div>
    <div class="list-group list-group-flush">
        @foreach ($settingsPages as $settingsPage)
            <a href="{{ route($settingsPage['route']) }}"
                class="list-group-item list-group-item-action {{ request()->routeIs($settingsPage['route']) ? 'active' : '' }}">
                {{ $settingsPage['title'] }}
            </a>
        @endforeach
    </div>
</div>
