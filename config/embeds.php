<?php

/*
|--------------------------------------------------------------------------
| Gömülebilen dış siteler
|--------------------------------------------------------------------------
| "Gömülü İçerik" bölümü yalnızca burada listelenen alan adlarındaki https adreslerini gösterir
| (yönetici yanlışlıkla ya da kötü niyetle güvenilmeyen bir siteyi sayfaya gömemesin).
| Adres, Content-Security-Policy frame-src listesine de otomatik eklenir (config/security-headers.php).
| Değer: yönetim panelinde gösterilen açıklama.
*/
return [
    'hosts' => [
        'docs.google.com' => 'Google Formlar, Dökümanlar, Sunumlar',
        'drive.google.com' => 'Google Drive (önizleme)',
        'www.google.com' => 'Google Haritalar (yalnızca /maps/embed)',
        'www.youtube-nocookie.com' => 'YouTube',
        'www.youtube.com' => 'YouTube',
        'player.vimeo.com' => 'Vimeo',
        'issuu.com' => 'Issuu (e-dergi)',
        'e.issuu.com' => 'Issuu (e-dergi)',
        'www.calameo.com' => 'Calaméo (e-dergi)',
        'www.canva.com' => 'Canva',
        'padlet.com' => 'Padlet',
        'view.genial.ly' => 'Genially',
        'prezi.com' => 'Prezi',
        'forms.office.com' => 'Microsoft Forms',
    ],
];
