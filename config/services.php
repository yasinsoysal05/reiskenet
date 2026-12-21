<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL') . '/auth/google/callback'),
    ],

    'instagram' => [
        'access_token' => env('INSTAGRAM_ACCESS_TOKEN'),
        'user_id' => env('INSTAGRAM_USER_ID'),
        'cache_ttl' => (int) env('INSTAGRAM_CACHE_TTL', 1800),
    ],

    'libretranslate' => [
        'url' => rtrim((string) env('LIBRETRANSLATE_URL', 'http://127.0.0.1:5000'), '/'),
        'api_key' => env('LIBRETRANSLATE_API_KEY'),
        'timeout' => (int) env('LIBRETRANSLATE_TIMEOUT', 60),
        'targets' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('LIBRETRANSLATE_TARGETS', 'en,ru'))
        ))),
    ],

    /*
    | Translation driver: auto | google | libretranslate
    | auto = Google if credentials file exists, otherwise LibreTranslate.
    */
    'translation' => [
        'driver' => env('TRANSLATION_DRIVER', 'auto'),
        'timeout' => (int) env('TRANSLATION_TIMEOUT', env('LIBRETRANSLATE_TIMEOUT', 60)),
        // Canonical content locale — only this locale may push mirrors to other languages.
        'source_locale' => env('TRANSLATION_SOURCE_LOCALE', 'tr'),
        'targets' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRANSLATION_TARGETS', env('LIBRETRANSLATE_TARGETS', 'en,ru')))
        ))),
        'google' => [
            'credentials' => env(
                'GOOGLE_TRANSLATE_CREDENTIALS',
                base_path('google/peaceful-google.json')
            ),
        ],
        'libretranslate' => [
            'url' => rtrim((string) env('LIBRETRANSLATE_URL', 'http://127.0.0.1:5000'), '/'),
            'api_key' => env('LIBRETRANSLATE_API_KEY'),
        ],
        'mymemory' => [
            // E-posta verilirse MyMemory günlük ücretsiz kotası 5.000 → 50.000 karaktere çıkar.
            'email' => env('MYMEMORY_EMAIL'),
        ],
        'google_web' => [
            // Google Translate'in web ucu (translate_a/single). Anahtarsız ve kotasız,
            // ama RESMİ DEĞİL: Google'ın kullanım şartlarına aykırı, habersiz kapanabilir
            // veya IP engeli getirebilir. Zincirde yedek sırada; kapatmak için
            // .env içine GOOGLE_WEB_TRANSLATE=false yazmak yeterli.
            'enabled' => filter_var(env('GOOGLE_WEB_TRANSLATE', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

];
