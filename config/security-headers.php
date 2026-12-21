<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    | Ön yüz için: kendi sunucumuzdaki dosyalar, Google Analytics / Tag Manager / Haritalar,
    | YouTube ve Vimeo gömmeleri. Yönetim paneli (/admin) bu başlıktan muaftır.
    */
    'content_security_policy' => implode('; ', [
        "default-src 'self'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://www.googletagmanager.com https://www.google-analytics.com https://www.gstatic.com https://www.google.com https://embed.tawk.to https://*.tawk.to https://www.clarity.ms",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' data: https://fonts.gstatic.com",
        "img-src 'self' data: blob: https:",
        "media-src 'self' https:",
        "connect-src 'self' https://www.google-analytics.com https://analytics.google.com https://region1.google-analytics.com https://www.googletagmanager.com https://www.google.com https://embed.tawk.to https://*.tawk.to https://www.clarity.ms https://*.clarity.ms",
        "frame-src 'self' https://embed.tawk.to https://*.tawk.to ".implode(' ', array_map(fn ($host) => 'https://'.$host, array_keys((require __DIR__.'/embeds.php')['hosts']))),
        "object-src 'none'",
    ]),

    'permissions_policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',

    'referrer_policy' => 'strict-origin-when-cross-origin',

    'hsts' => 'max-age=31536000; includeSubDomains',

];
