<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Doğrulama Dil Satırları
    |--------------------------------------------------------------------------
    */

    // İletişim formu
    'fullNameRequired'   => 'Lütfen geçerli bir ad soyad girin.',
    'emailRequired'      => 'Lütfen geçerli bir e-posta adresi girin.',
    'subjectRequired'    => 'Lütfen geçerli bir konu girin.',
    'phoneRequired'      => 'Lütfen geçerli bir telefon numarası girin.',
    'messageRequired'    => 'Lütfen geçerli bir mesaj girin.',
    'recapthchaRequired' => 'Lütfen reCAPTCHA doğrulamasını tamamlayın.',

    'accepted'             => ':attribute alanı kabul edilmelidir.',
    'active_url'           => ':attribute geçerli bir URL değil.',
    'after'                => ':attribute, :date tarihinden sonraki bir tarih olmalıdır.',
    'after_or_equal'       => ':attribute, :date tarihine eşit veya sonraki bir tarih olmalıdır.',
    'alpha'                => ':attribute alanı yalnızca harf içerebilir.',
    'alpha_dash'           => ':attribute alanı yalnızca harf, rakam, tire ve alt çizgi içerebilir.',
    'alpha_num'            => ':attribute alanı yalnızca harf ve rakam içerebilir.',
    'array'                => ':attribute bir dizi olmalıdır.',
    'before'               => ':attribute, :date tarihinden önceki bir tarih olmalıdır.',
    'before_or_equal'      => ':attribute, :date tarihine eşit veya önceki bir tarih olmalıdır.',
    'between'              => [
        'numeric' => ':attribute, :min ile :max arasında olmalıdır.',
        'file'    => ':attribute, :min ile :max kilobayt arasında olmalıdır.',
        'string'  => ':attribute, :min ile :max karakter arasında olmalıdır.',
        'array'   => ':attribute, :min ile :max öğe arasında olmalıdır.',
    ],
    'boolean'              => ':attribute alanı doğru veya yanlış olmalıdır.',
    'confirmed'            => ':attribute onayı eşleşmiyor.',
    'date'                 => ':attribute geçerli bir tarih değil.',
    'date_format'          => ':attribute, :format biçimiyle eşleşmiyor.',
    'different'            => ':attribute ile :other farklı olmalıdır.',
    'digits'               => ':attribute, :digits basamaklı olmalıdır.',
    'digits_between'       => ':attribute, :min ile :max basamak arasında olmalıdır.',
    'dimensions'           => ':attribute geçersiz görsel boyutlarına sahip.',
    'distinct'             => ':attribute alanında yinelenen bir değer var.',
    'email'                => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'exists'               => 'Seçilen :attribute geçersiz.',
    'file'                 => ':attribute bir dosya olmalıdır.',
    'filled'               => ':attribute alanının bir değeri olmalıdır.',
    'gt'                   => [
        'numeric' => ':attribute, :value değerinden büyük olmalıdır.',
        'file'    => ':attribute, :value kilobayttan büyük olmalıdır.',
        'string'  => ':attribute, :value karakterden uzun olmalıdır.',
        'array'   => ':attribute, :value öğeden fazla olmalıdır.',
    ],
    'gte'                  => [
        'numeric' => ':attribute, :value değerine eşit veya büyük olmalıdır.',
        'file'    => ':attribute, :value kilobayta eşit veya büyük olmalıdır.',
        'string'  => ':attribute, :value karaktere eşit veya daha uzun olmalıdır.',
        'array'   => ':attribute, en az :value öğeye sahip olmalıdır.',
    ],
    'image'                => ':attribute bir görsel olmalıdır.',
    'in'                   => 'Seçilen :attribute geçersiz.',
    'in_array'             => ':attribute alanı :other içinde mevcut değil.',
    'integer'              => ':attribute bir tam sayı olmalıdır.',
    'ip'                   => ':attribute geçerli bir IP adresi olmalıdır.',
    'ipv4'                 => ':attribute geçerli bir IPv4 adresi olmalıdır.',
    'ipv6'                 => ':attribute geçerli bir IPv6 adresi olmalıdır.',
    'json'                 => ':attribute geçerli bir JSON dizesi olmalıdır.',
    'lt'                   => [
        'numeric' => ':attribute, :value değerinden küçük olmalıdır.',
        'file'    => ':attribute, :value kilobayttan küçük olmalıdır.',
        'string'  => ':attribute, :value karakterden kısa olmalıdır.',
        'array'   => ':attribute, :value öğeden az olmalıdır.',
    ],
    'lte'                  => [
        'numeric' => ':attribute, :value değerine eşit veya küçük olmalıdır.',
        'file'    => ':attribute, :value kilobayta eşit veya küçük olmalıdır.',
        'string'  => ':attribute, :value karaktere eşit veya daha kısa olmalıdır.',
        'array'   => ':attribute, :value öğeden fazla içermemelidir.',
    ],
    'max'                  => [
        'numeric' => ':attribute, :max değerinden büyük olamaz.',
        'file'    => ':attribute, :max kilobayttan büyük olamaz.',
        'string'  => ':attribute, :max karakterden uzun olamaz.',
        'array'   => ':attribute, :max öğeden fazla içeremez.',
    ],
    'mimes'                => ':attribute şu türde bir dosya olmalıdır: :values.',
    'mimetypes'            => ':attribute şu türde bir dosya olmalıdır: :values.',
    'min'                  => [
        'numeric' => ':attribute en az :min olmalıdır.',
        'file'    => ':attribute en az :min kilobayt olmalıdır.',
        'string'  => ':attribute en az :min karakter olmalıdır.',
        'array'   => ':attribute en az :min öğeye sahip olmalıdır.',
    ],
    'not_in'               => 'Seçilen :attribute geçersiz.',
    'not_regex'            => ':attribute biçimi geçersiz.',
    'numeric'              => ':attribute bir sayı olmalıdır.',
    'present'              => ':attribute alanı mevcut olmalıdır.',
    'regex'                => ':attribute biçimi geçersiz.',
    'required'             => ':attribute alanı zorunludur.',
    'required_if'          => ':other, :value olduğunda :attribute alanı zorunludur.',
    'required_unless'      => ':other, :values içinde olmadığında :attribute alanı zorunludur.',
    'required_with'        => ':values mevcut olduğunda :attribute alanı zorunludur.',
    'required_with_all'    => ':values mevcut olduğunda :attribute alanı zorunludur.',
    'required_without'     => ':values mevcut olmadığında :attribute alanı zorunludur.',
    'required_without_all' => ':values değerlerinin hiçbiri mevcut olmadığında :attribute alanı zorunludur.',
    'same'                 => ':attribute ile :other eşleşmelidir.',
    'size'                 => [
        'numeric' => ':attribute, :size olmalıdır.',
        'file'    => ':attribute, :size kilobayt olmalıdır.',
        'string'  => ':attribute, :size karakter olmalıdır.',
        'array'   => ':attribute, :size öğe içermelidir.',
    ],
    'string'               => ':attribute bir metin olmalıdır.',
    'timezone'             => ':attribute geçerli bir saat dilimi olmalıdır.',
    'unique'               => ':attribute zaten kullanılıyor.',
    'uploaded'             => ':attribute yüklenemedi.',
    'url'                  => ':attribute biçimi geçersiz.',

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'özel-mesaj',
        ],
    ],

    'attributes' => [
        'email' => 'E-posta',
        'password' => 'Şifre',
        'user_name' => 'Kullanıcı adı',
        'title' => 'Başlık',
        'role' => 'Rol',
        'url' => 'Eski adres',
        'redirect_url' => 'Yeni adres',
    ],

];
