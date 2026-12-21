<?php

/**
 * Ziyaretçi sayfa önbelleği (App\Http\Middleware\CacheGuestPages): oturum açmamış ziyaretçilerin GET sayfaları
 * hazır HTML olarak saklanır; yüklü sunucuda her istekte onlarca sorgu + şablon çizimi yerine tek dosya okunur.
 * İçerik (sayfa, yazı, menü, alt bant, ayar…) kaydedilince hepsi geçersiz olur (App\Support\PageCache::flush()).
 */
return [
    // Varsayılan: yalnızca production'da açık (yerelde şablon değişikliği hemen görünsün). PAGE_CACHE=true / false ile zorlanır.
    'enabled' => env('PAGE_CACHE', env('APP_ENV') === 'production'),
    // Güvenlik ağı: içerik olayı kaçsa bile en geç bu kadar saniye sonra (ve her gece yarısı: tarihe bağlı içerik) yenilenir.
    // İçerik kaydedilince zaten hemen yenilendiği için uzun tutulur (düşük trafikli sayfalar sık soğumasın).
    'ttl' => (int) env('PAGE_CACHE_TTL', 21600),
    // Eski kopyanın saklanma süresi (saniye): veritabanı / uygulama hatasında (5xx) süresi dolmuş kopya yine sunulur.
    'stale_ttl' => (int) env('PAGE_CACHE_STALE_TTL', 604800),
    // Önbelleğe girebilen sorgu parametreleri (diğer parametreli istekler önbelleksiz çalışır; önbellek şişmesin).
    'allowed_query' => ['page', 'haber_sayfa'],
    // Reklam / izleme parametreleri sayfanın çıktısını değiştirmez (kampanya kodunu tarayıcıdaki betik işler): önbellek anahtarından
    // çıkarılır, yani `/anaokulu?utm_source=ga…` ile `/anaokulu` aynı hazır kopyayı kullanır. Aksi halde her reklam tıklaması
    // önbelleksiz (yaklaşık 3 kat yavaş) üretilirdi.
    'ignored_query' => [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
        'gclid', 'gbraid', 'wbraid', 'gad_source', 'gad_campaignid', 'fbclid', 'msclkid', 'okul',
    ],
];
