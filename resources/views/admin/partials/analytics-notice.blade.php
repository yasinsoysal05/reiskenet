@unless (\App\Support\AnalyticsSnapshot::configured())
    <div class="alert alert-warning small mb-4">
        <i class="ti ti-chart-bar me-1"></i>
        Google Analytics bağlı değil; bu sayfadaki grafikler GA4 bağlantısı kurulunca dolar.
        Bağlantı için sunucudaki <code>.env</code> dosyasına <code>ANALYTICS_PROPERTY_ID</code> (GA4 mülk numarası) yazılmalı
        ve servis hesabı anahtarı <code>google/analytics-service-account.json</code> konumuna konmalıdır.
    </div>
@endunless
