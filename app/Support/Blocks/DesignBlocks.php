<?php

namespace App\Support\Blocks;

/**
 * Tasarımdaki bölümlerin alanlı karşılıkları: metin, görsel, bağlantı ve listeler panelden tek tek düzenlenir.
 * Şablonlar resources/views/site/blocks/{tip}.blade.php tasarımın HTML'ini üretir. Eski "HTML bölümü" kayıtlarını bu tiplere
 * HtmlBlockConverter çevirir; bir şablonun HTML'i değişirse çevirici de birlikte güncellenmelidir (php artisan blocks:convert-html --dry-run).
 */
class DesignBlocks
{
    private const MODULES = ['pages', 'products', 'product_categories'];

    // ------------------------------------------------------------------ ortak alanlar

    private static function text(string $label, array $o = []): array
    {
        return ['type' => 'text', 'label' => $label] + $o;
    }

    private static function area(string $label, array $o = []): array
    {
        return ['type' => 'textarea', 'label' => $label, 'rows' => 3] + $o;
    }

    private static function link(string $label = 'Bağlantı', array $o = []): array
    {
        return ['type' => 'link', 'label' => $label] + $o;
    }

    private static function select(string $label, array $options, string $default, array $o = []): array
    {
        return ['type' => 'select', 'label' => $label, 'options' => $options, 'default' => $default] + $o;
    }

    private static function icon(array $o = []): array
    {
        return self::select('İkon', Ui::ICONS, '', $o);
    }

    /** Liste alanı: $name tek öğenin adı ("Kart" → "Kart ekle"), $title öğe başlığında görünen alan. */
    private static function items(string $label, string $name, string $title, array $fields, array $o = []): array
    {
        return ['type' => 'repeater', 'label' => $label, 'item_name' => $name, 'item_label' => $title, 'add_label' => $name.' ekle', 'fields' => $fields] + $o;
    }

    private static function lines(string $label, array $o = []): array
    {
        return ['type' => 'list', 'label' => $label] + $o;
    }

    /** Görsel + alternatif metin. */
    private static function image(string $key = 'image', string $label = 'Görsel', array $o = []): array
    {
        return BlockDefinitions::image($key, $label, ['alt' => true] + $o);
    }

    /** Üst başlık, başlık ve açıklama. */
    private static function head(bool $text = true): array
    {
        return [
            'eyebrow' => self::text('Üst başlık', ['width' => 'third']),
            'title' => self::text('Başlık', ['width' => 'twothirds']),
        ] + ($text ? ['text' => self::area('Açıklama', ['rows' => 2])] : []);
    }

    /** Ayarlar sekmesi: başlık düzeni, zemin, bölüm kimliği. */
    private static function settings(string $background = 'white', ?string $layout = null, string $anchor = ''): array
    {
        $out = [];
        if ($layout !== null) {
            $out['head_style'] = self::select('Başlık düzeni', ['simple' => 'Alt alta', 'title' => 'Büyük başlık', 'split' => 'Açıklama sağda'], $layout, ['group' => 'settings', 'width' => 'half']);
        }
        if ($background !== '') {
            $out['background'] = self::select('Zemin', ['white' => 'Beyaz', 'light' => 'Açık gri', 'dark' => 'Koyu'], $background, ['group' => 'settings', 'width' => 'half']);
        }

        return $out + [
            'anchor' => BlockDefinitions::anchor($anchor),
            'heading_id' => ['type' => 'text', 'group' => 'settings', 'label' => 'Başlık kimliği', 'hidden' => true],
        ];
    }

    private static function buttons(string $label = 'Butonlar', array $o = []): array
    {
        $custom = ['link', 'phone', 'mail'];

        return self::items($label, 'Buton', 'label', [
            'label' => self::text('Buton yazısı', ['width' => 'half']),
            'action' => self::select('Tıklayınca', ['link' => 'Bağlantıya gider', 'whatsapp' => 'WhatsApp açar', 'phone' => 'Telefonla arar', 'mail' => 'E-posta yazar'], 'link', ['width' => 'half', 'help' => 'Telefon, e-posta ve WhatsApp numarası Ayarlar › Genel\'den gelir.']),
            'url' => self::link('Bağlantı', ['show_if' => ['action' => 'link']]),
            'message' => self::text('WhatsApp hazır mesajı', ['show_if' => ['action' => 'whatsapp'], 'help' => 'Boşsa Ayarlar › Genel\'deki mesaj kullanılır.']),
            'style' => self::select('Görünüm', ['primary' => 'Dolu', 'ghost' => 'Çerçeveli'], 'primary', ['width' => 'half', 'show_if' => ['action' => $custom]]),
            'icon' => self::icon(['width' => 'half', 'show_if' => ['action' => $custom]]),
        ], $o);
    }

    private static function crumbs(): array
    {
        return [
            'crumb' => self::text('Konum yolundaki ad', ['group' => 'settings', 'width' => 'half', 'help' => 'Boşsa başlık kullanılır.']),
            'parents' => self::items('Konum yolundaki üst sayfalar', 'Üst sayfa', 'label', [
                'label' => self::text('Ad', ['width' => 'half']),
                'url' => self::link('Bağlantı', ['width' => 'half']),
            ], ['group' => 'settings', 'inline' => true, 'help' => '"Ana Sayfa" kendiliğinden eklenir.']),
        ];
    }

    private static function stats(string $group = 'items'): array
    {
        return self::items('Rakamlar', 'Rakam', 'label', [
            'value' => self::text('Değer', ['width' => 'quarter', 'placeholder' => '18']),
            'suffix' => self::text('Ek', ['width' => 'quarter', 'placeholder' => '+']),
            'label' => self::text('Açıklama', ['width' => 'half', 'placeholder' => 'yıllık deneyim']),
        ], ['group' => $group, 'inline' => true]);
    }

    private static function specs(string $label = 'Özet değerler', array $o = []): array
    {
        return self::items($label, 'Değer', 'label', [
            'label' => self::text('Özellik', ['width' => 'half', 'placeholder' => 'Ağırlık']),
            'value' => self::text('Değer', ['width' => 'quarter', 'placeholder' => '190']),
            'unit' => self::text('Birim', ['width' => 'quarter', 'placeholder' => 'kg']),
        ], ['inline' => true] + $o);
    }

    /** Malzeme / kalınlık çubukları. */
    private static function ranges(array $o = []): array
    {
        return [
            'ranges' => self::items('Malzemeler', 'Malzeme', 'label', [
                'label' => self::text('Malzeme', ['width' => 'half']),
                'min' => self::text('En az', ['width' => 'quarter', 'placeholder' => '0,60']),
                'max' => self::text('En çok', ['width' => 'quarter', 'placeholder' => '0,80']),
            ], ['inline' => true] + $o),
            'unit' => self::text('Birim', ['default' => 'mm', 'width' => 'third'] + $o),
            'axis_min' => self::text('Ölçek başlangıcı', ['default' => '0,30', 'width' => 'third'] + $o),
            'axis_max' => self::text('Ölçek sonu', ['default' => '0,90', 'width' => 'third'] + $o),
        ];
    }

    private static function block(string $name, string $icon, string $category, string $description, array $fields, array $o = []): array
    {
        return $o + ['name' => $name, 'icon' => 'ti '.$icon, 'description' => $description, 'category' => $category, 'modules' => self::MODULES, 'fields' => $fields];
    }

    // ------------------------------------------------------------------ bloklar

    public static function all(): array
    {
        return self::headers() + self::sections() + self::productSections();
    }

    private static function headers(): array
    {
        return [
            'home-hero' => self::block('Ana sayfa girişi', 'ti-home', 'header', 'Video arka planlı büyük giriş: başlık, butonlar ve rakam şeridi.', [
                'eyebrow' => self::text('Üst başlık'),
                'title' => self::area('Başlık', ['rows' => 2, 'help' => 'Her satır ayrı çizilir. Vurgulanacak sözcükleri *yıldız* arasına alın.']),
                'buttons' => self::buttons(),
                'scroll_label' => self::text('Kaydırma yazısı', ['group' => 'settings', 'width' => 'half']),
                'scroll_url' => self::link('Kaydırınca gidilecek bölüm', ['group' => 'settings', 'width' => 'half']),
                ...BlockDefinitions::image('image', 'Kapak görseli (video yüklenene kadar)', ['group' => 'media']),
                'video' => ['type' => 'video', 'label' => 'Arka plan videosu (MP4)', 'group' => 'media'],
                'stats' => self::stats(),
                ...self::settings('', null, 'hero'),
            ], ['unique' => true]),
            'page-header' => self::block('Sayfa başlığı', 'ti-heading', 'header', 'Sayfanın üst alanı: konum yolu, başlık, açıklama; isteğe bağlı fotoğraf, buton, sekme ve rakamlar.', [
                ...self::head(),
                'buttons' => self::buttons(),
                ...BlockDefinitions::image('image', 'Arka plan fotoğrafı (boşsa düz koyu zemin)', ['group' => 'media']),
                'products' => self::items('Sağdaki ürün görselleri (en çok 3)', 'Görsel', 'image', BlockDefinitions::image('image', 'Görsel'), ['group' => 'media', 'thumb' => 'image', 'max' => 3]),
                'stats' => self::stats(),
                'ghost' => self::text('Arkadaki silik yazı', ['group' => 'settings', 'width' => 'half']),
                'size' => self::select('Yükseklik', ['small' => 'Normal', 'tall' => 'Yüksek'], 'small', ['group' => 'settings', 'width' => 'half']),
                'tabs' => self::items('Sekmeler', 'Sekme', 'label', [
                    'label' => self::text('Ad', ['width' => 'third']),
                    'url' => self::link('Bağlantı', ['width' => 'third']),
                    'icon' => self::icon(['width' => 'third']),
                    'active' => ['type' => 'toggle', 'label' => 'Bu sayfa', 'default' => false],
                ], ['group' => 'settings', 'help' => 'Fotoğraf / video galerisi arasındaki geçiş gibi.']),
                ...self::crumbs(),
                ...self::settings(''),
            ], ['unique' => true]),
            'category-header' => self::block('Ürün kategorisi başlığı', 'ti-category', 'header', 'Kategori sayfasının üst alanı: açıklama, özet değerler ve ürün görseli.', [
                ...self::head(),
                'specs' => self::specs(),
                ...self::image('image', 'Ürün görseli', ['group' => 'media']),
                'natural' => ['type' => 'toggle', 'label' => 'Küçük görsel: büyütmeden göster', 'default' => false, 'group' => 'media'],
                'dimension' => self::text('Görselin altındaki ölçü yazısı', ['group' => 'media', 'placeholder' => 'Giriş 250 – 700 mm']),
                ...BlockDefinitions::image('background_image', 'Arka plan fotoğrafı (isteğe bağlı)', ['group' => 'media']),
                'ghost' => self::text('Arkadaki silik yazı', ['group' => 'settings']),
                ...self::crumbs(),
                ...self::settings(''),
            ], ['unique' => true]),
            'page-nav' => self::block('Sayfa içi menü', 'ti-list', 'header', 'Sayfanın bölümlerine kayan yatay menü (Genel Bakış, Teknik Özellikler, SSS…).', [
                'items' => self::items('Bağlantılar', 'Bağlantı', 'label', [
                    'label' => self::text('Ad', ['width' => 'half']),
                    'url' => self::link('Bölüm (#kimlik)', ['width' => 'half', 'placeholder' => '#teknik-ozellikler']),
                ], ['inline' => true]),
            ], ['unique' => true]),
        ];
    }

    private static function sections(): array
    {
        $titleText = [
            'title' => self::text('Başlık'),
            'text' => self::area('Metin'),
        ];
        $iconCard = ['icon' => self::icon(['width' => 'third']), 'title' => self::text('Başlık', ['width' => 'twothirds']), 'text' => self::area('Metin')];

        return [
            'marquee' => self::block('Kayan yazı şeridi', 'ti-arrows-left-right', 'content', 'Yana doğru sürekli akan kısa ifadeler.', [
                'items' => self::lines('İfadeler', ['add_label' => 'İfade ekle']),
            ], ['unique' => true]),
            'category-cards' => self::block('Ürün grubu kartları', 'ti-layout-board', 'content', 'Ana sayfadaki büyük ürün grubu kartları. İlk kart geniş çizilir.', [
                ...self::head(),
                'items' => self::items('Kartlar', 'Kart', 'title', [
                    'number' => self::text('Köşe rakamı', ['width' => 'quarter', 'placeholder' => '05']),
                    'tag' => self::text('Etiket', ['width' => 'quarter', 'placeholder' => '5 model']),
                    'title' => self::text('Başlık', ['width' => 'half']),
                    'subtitle' => self::text('Alt başlık'),
                    'text' => self::area('Metin'),
                    'chips' => self::lines('Kısa özellikler', ['add_label' => 'Özellik ekle']),
                    'link_label' => self::text('Bağlantı yazısı', ['width' => 'half']),
                    'url' => self::link('Bağlantı', ['width' => 'half']),
                    ...self::image(),
                ], ['group' => 'items', 'thumb' => 'image']),
                ...self::settings('white', 'split'),
            ]),
            'model-showcase' => self::block('Kaydırmalı model tanıtımı', 'ti-carousel-horizontal', 'content', 'Sayfa kaydıkça sırayla değişen modeller (R-Pro serisi).', [
                ...self::head(),
                'items' => self::items('Modeller', 'Model', 'title', [
                    'kicker' => self::text('Üst yazı', ['width' => 'half']),
                    'title' => self::text('Model adı', ['width' => 'half']),
                    'text' => self::area('Metin'),
                    'specs' => self::specs(),
                    'buttons' => self::buttons(),
                    ...self::image(),
                ], ['group' => 'items', 'thumb' => 'image']),
                ...self::settings('', null, 'seri'),
            ], ['unique' => true]),
            'feature-cards' => self::block('Neden REİS kartları', 'ti-award', 'content', 'Numaralı ve ikonlu avantaj kartları.', [
                ...self::head(),
                'items' => self::items('Kartlar', 'Kart', 'title', $iconCard + [
                    'big_value' => self::text('Büyük rakam', ['width' => 'half', 'help' => 'Yazılırsa kart geniş çizilir.']),
                    'big_unit' => self::text('Rakamın birimi', ['width' => 'half']),
                ], ['group' => 'items']),
                'layout' => self::select('Kart düzeni', ['mixed' => 'Karışık (2 geniş + 3\'lü)', 'four' => '4 sütun'], 'four', ['group' => 'settings', 'width' => 'half']),
                ...self::settings('light', 'title'),
            ]),
            'cta-band' => self::block('Çağrı bandı', 'ti-speakerphone', 'cta', 'Başlık, kısa metin ve butonlardan oluşan yatay çağrı.', [
                'title' => self::text('Başlık'),
                'text' => self::area('Açıklama', ['rows' => 2]),
                'buttons' => self::buttons(),
                'style' => self::select('Görünüm', ['band' => 'Sayfa ortası', 'product' => 'Ürün sayfası', 'closing' => 'Sayfa sonu (büyük)'], 'product', ['group' => 'settings']),
                ...self::settings(''),
            ]),
            'image-panels' => self::block('Açılan fotoğraf panelleri', 'ti-layout-columns', 'content', 'Üzerine gelince genişleyen fotoğraflar (uygulama alanları) ve isteğe bağlı malzeme listesi.', [
                ...self::head(),
                'items' => self::items('Paneller', 'Panel', 'title', $titleText + self::image(), ['group' => 'items', 'thumb' => 'image']),
                'list_title' => self::text('Liste başlığı', ['group' => 'layout']),
                'list_text' => self::area('Liste açıklaması', ['group' => 'layout', 'rows' => 2]),
                'list' => self::items('Liste', 'Satır', 'label', [
                    'label' => self::text('Ad', ['width' => 'half']),
                    'value' => self::text('Değer', ['width' => 'half']),
                ], ['group' => 'layout', 'inline' => true]),
                ...self::settings('white', 'title'),
            ], ['unique' => true]),
            'testimonials' => self::block('Müşteri yorumları', 'ti-quote', 'content', 'Yorum kartları: kaydırmalı şerit ya da ızgara.', [
                ...self::head(),
                'items' => self::items('Yorumlar', 'Yorum', 'name', [
                    'text' => self::area('Yorum', ['rows' => 4]),
                    'name' => self::text('Ad / firma', ['width' => 'half']),
                    'role' => self::text('Unvan', ['width' => 'half']),
                ], ['group' => 'items']),
                'layout' => self::select('Düzen', ['slider' => 'Kaydırmalı şerit', 'grid' => 'Izgara'], 'grid', ['group' => 'settings', 'width' => 'half']),
                'hint' => self::text('Şeridin altındaki not', ['group' => 'settings', 'width' => 'half', 'show_if' => ['layout' => 'slider']]),
                ...self::settings('white'),
            ]),
            'faq' => self::block('Sık sorulan sorular', 'ti-help-circle', 'content', 'Açılır soru ve cevaplar.', [
                ...self::head(),
                'items' => self::items('Sorular', 'Soru', 'question', [
                    'question' => self::text('Soru'),
                    'answer' => ['type' => 'richtext', 'label' => 'Cevap', 'height' => 180],
                ], ['group' => 'items']),
                'link_label' => self::text('Bağlantı yazısı', ['width' => 'half', 'placeholder' => 'Soru sorun']),
                'link_url' => self::link('Bağlantı', ['width' => 'half']),
                ...self::image('image', 'Yandaki görsel (isteğe bağlı)', ['group' => 'media']),
                'contain' => ['type' => 'toggle', 'label' => 'Görseli kırpmadan sığdır', 'default' => false, 'group' => 'media'],
                'layout' => self::select('Düzen', ['side' => 'Başlık solda', 'home' => 'Başlık solda, butonlu (ana sayfa)', 'stack' => 'Başlık üstte'], 'side', ['group' => 'settings', 'width' => 'half', 'help' => 'Görsel ve bağlantı yalnızca başlık soldayken görünür.']),
                ...self::settings('white', null, 'sss'),
            ]),
            'documents' => self::block('Katalog ve dökümanlar', 'ti-file-download', 'content', 'Kapak görselli, indirilebilir PDF kartları.', [
                ...self::head(),
                'items' => self::items('Dökümanlar', 'Döküman', 'title', [
                    'title' => self::text('Ad', ['width' => 'half']),
                    'tag' => self::text('Etiket', ['width' => 'half', 'placeholder' => 'PDF · 0.4 MB']),
                    'text' => self::area('Açıklama', ['rows' => 2]),
                    'file' => ['type' => 'file', 'label' => 'Dosya'],
                    ...self::image('image', 'Kapak görseli'),
                ], ['group' => 'items', 'thumb' => 'image']),
                'button_label' => self::text('Buton yazısı', ['default' => 'İndir', 'width' => 'half']),
                ...self::settings('light', 'title'),
            ]),
            'legal-text' => self::block('Yasal metin', 'ti-gavel', 'article', 'KVKK, çerez politikası gibi dar sütunlu metin ve altında vurgulu not.', [
                'content' => ['type' => 'richtext', 'label' => 'Metin'],
                'note' => self::area('Vurgulu not (isteğe bağlı)', ['rows' => 2]),
                'background' => self::settings('white')['background'],
                'anchor' => BlockDefinitions::anchor(),
            ]),
            'timeline' => self::block('Zaman çizelgesi', 'ti-timeline', 'content', 'Yıllara göre fuar ve etkinlikler.', [
                ...self::head(),
                'items' => self::items('Yıllar', 'Yıl', 'year', [
                    'year' => self::text('Yıl', ['width' => 'quarter']),
                    'events' => self::items('Etkinlikler', 'Etkinlik', 'title', [
                        'title' => self::text('Etkinlik', ['width' => 'half']),
                        'place' => self::text('Yer', ['width' => 'half']),
                    ], ['inline' => true]),
                ], ['group' => 'items']),
                ...self::settings('dark', 'title'),
            ]),
            'contact-cards' => self::block('İletişim kartları', 'ti-address-book', 'cta', 'Telefon, e-posta, WhatsApp gibi kanallar.', [
                'items' => self::items('Kartlar', 'Kart', 'title', [
                    'kind' => self::select('Kanal', ['phone' => 'Telefon', 'mail' => 'E-posta', 'whatsapp' => 'WhatsApp', 'link' => 'Başka bağlantı'], 'link', ['help' => 'Telefon, e-posta ve WhatsApp numarası Ayarlar › Genel\'den gelir.']),
                    'title' => self::text('Başlık', ['width' => 'half']),
                    'value' => self::text('Altındaki yazı', ['width' => 'half', 'help' => 'Telefon ve e-postada boş bırakın: Ayarlar\'daki numara / adres yazılır.']),
                    'link_label' => self::text('Bağlantı yazısı', ['width' => 'half']),
                    'message' => self::text('WhatsApp hazır mesajı', ['width' => 'half', 'show_if' => ['kind' => 'whatsapp']]),
                    'url' => self::link('Bağlantı', ['width' => 'half', 'show_if' => ['kind' => 'link']]),
                    'icon' => self::icon(['width' => 'half', 'show_if' => ['kind' => 'link']]),
                ]),
                'background' => self::settings('white')['background'],
                'anchor' => BlockDefinitions::anchor(),
            ]),
            'map-card' => self::block('Harita', 'ti-map-pin', 'cta', 'Google Haritalar ve üzerinde adres kartı.', [
                ...self::head(false),
                'query' => self::text('Haritada aranacak adres', ['help' => 'Google Haritalar\'da arattığınız gibi yazın.']),
                'tag' => self::text('Kart etiketi', ['width' => 'half']),
                'card_title' => self::text('Kart başlığı', ['width' => 'half']),
                'address' => self::area('Adres', ['rows' => 2]),
                'link_label' => self::text('Yol tarifi yazısı', ['width' => 'half']),
                ...self::settings('dark', 'title'),
            ]),
            'service-cards' => self::block('Hizmet kartları', 'ti-tool', 'content', 'Numaralı ve ikonlu hizmetler.', [
                ...self::head(),
                'items' => self::items('Hizmetler', 'Hizmet', 'title', $iconCard, ['group' => 'items']),
                ...self::settings('white', 'title'),
            ]),
            'process-steps' => self::block('Süreç adımları', 'ti-list-numbers', 'content', 'Yan yana numaralı adımlar.', [
                ...self::head(),
                'items' => self::items('Adımlar', 'Adım', 'title', $titleText, ['group' => 'items']),
                ...self::settings('dark', 'title'),
            ]),
            'story' => self::block('Hikâye: görsel + metin', 'ti-photo-heart', 'content', 'Solda etiketli büyük görsel, sağda metin ve butonlar.', [
                'eyebrow' => self::text('Üst başlık'),
                'title' => self::area('Öne çıkan cümle', ['rows' => 2]),
                'content' => ['type' => 'richtext', 'label' => 'Metin', 'height' => 240],
                'buttons' => self::buttons(),
                ...self::image('image', 'Görsel', ['group' => 'media']),
                'tag_value' => self::text('Etiketteki rakam', ['group' => 'media', 'width' => 'half', 'placeholder' => '18+']),
                'tag_label' => self::text('Etiketteki yazı', ['group' => 'media', 'width' => 'half']),
                ...self::settings('white'),
            ]),
            'info-cards' => self::block('Bilgi kartları', 'ti-info-square', 'content', 'Solda giriş metni, sağda numaralı bilgi kartları.', [
                ...self::head(),
                'items' => self::items('Kartlar', 'Kart', 'title', [
                    'title' => self::text('Başlık'),
                    'content' => ['type' => 'richtext', 'label' => 'Metin', 'height' => 240],
                ], ['group' => 'items']),
                ...self::settings('white'),
            ]),
            'article-aside' => self::block('Makale + avantaj listesi', 'ti-article', 'content', 'Solda alt başlıklı metin, sağda numaralı liste.', [
                'eyebrow' => self::text('Üst başlık', ['width' => 'third']),
                'title' => self::text('Başlık', ['width' => 'twothirds']),
                'lead' => self::area('Giriş paragrafı'),
                'sections' => self::items('Alt başlıklar', 'Alt başlık', 'title', [
                    'title' => self::text('Başlık'),
                    'content' => ['type' => 'richtext', 'label' => 'Metin', 'height' => 240],
                ]),
                'aside_title' => self::text('Liste başlığı', ['group' => 'items']),
                'items' => self::items('Sağdaki liste', 'Madde', 'title', $titleText + [
                    'green' => ['type' => 'toggle', 'label' => 'Yeşil vurgulu', 'default' => false],
                ], ['group' => 'items']),
                ...self::settings('light'),
            ]),
            'link-cards' => self::block('Bağlantı kartları', 'ti-external-link', 'content', 'Görselli ya da ikonlu, tamamı tıklanabilir kartlar.', [
                ...self::head(),
                'items' => self::items('Kartlar', 'Kart', 'title', [
                    'count' => self::text('Üst yazı', ['width' => 'third', 'placeholder' => '3 ürün']),
                    'title' => self::text('Başlık', ['width' => 'twothirds']),
                    'text' => self::area('Metin', ['rows' => 2]),
                    'link_label' => self::text('Bağlantı yazısı', ['width' => 'half']),
                    'url' => self::link('Bağlantı', ['width' => 'half']),
                    ...self::image(),
                    'icon' => self::icon(['help' => 'Görsel yoksa ikonlu, renkli zeminli kart çizilir.']),
                ], ['group' => 'items', 'thumb' => 'image']),
                ...self::settings('light', 'simple'),
            ]),
        ];
    }

    private static function productSections(): array
    {
        return [
            'product-hero' => self::block('Ürün üst alanı', 'ti-box', 'product', 'Ürün sayfasının girişi: görseller, video, özet, öne çıkan değerler, rozetler ve butonlar. Ürün adı "Genel" sekmesinden gelir.', [
                'eyebrow' => self::text('Üst başlık', ['placeholder' => 'Çatı kenet makinesi', 'help' => 'Ürün adının üstündeki küçük yazı. Ürün adı "Genel" sekmesindedir.']),
                'text' => self::area('Özet', ['help' => 'Ürün adının altındaki giriş paragrafı.']),
                'specs' => self::specs('Öne çıkan değerler'),
                'badges' => self::items('Rozetler', 'Rozet', 'label', [
                    'label' => self::text('Yazı', ['width' => 'half', 'placeholder' => 'CE Sertifikalı']),
                    'icon' => self::icon(['width' => 'half', 'default' => 'check']),
                ], ['inline' => true]),
                'gallery' => self::items('Ürün görselleri', 'Görsel', 'alt', [
                    ...BlockDefinitions::image('image', 'Görsel', ['alt' => 'alt']),
                    'photo' => ['type' => 'toggle', 'label' => 'Fotoğraf (kutuyu tam doldurur)', 'default' => false, 'help' => 'Arka planı kesilmiş ürün görsellerinde kapalı bırakın.'],
                ], ['group' => 'media', 'thumb' => 'image', 'bulk' => 'image', 'bulk_label' => 'Toplu yükle', 'help' => 'İlk görsel sayfada büyük açılır; sırayı sürükleyerek değiştirin.']),
                'video' => self::text('Tanıtım videosu (YouTube)', ['group' => 'media', 'format' => 'video-url', 'width' => 'half', 'placeholder' => 'https://youtu.be/…']),
                'video_title' => self::text('Video başlığı', ['group' => 'media', 'width' => 'half']),
                ...BlockDefinitions::image('video_image', 'Video kapak görseli (boşsa YouTube kapağı)', ['group' => 'media', 'ratio' => '16:9']),
                'brochure' => ['type' => 'file', 'label' => 'Broşür / katalog (PDF)', 'group' => 'buttons'],
                'brochure_label' => self::text('Broşür butonunun yazısı', ['group' => 'buttons', 'width' => 'half', 'placeholder' => 'Katalog İndir']),
                'note' => self::text('Butonların altındaki not', ['group' => 'buttons', 'help' => '"Bilgi Alın" ve WhatsApp butonları kendiliğinden gelir.']),
            ], ['modules' => ['products'], 'unique' => true]),
            'overview' => self::block('Genel bakış', 'ti-eye', 'product', 'Tanıtım metni ve maddeler; yanda büyük rakamlar ya da görsel.', [
                'eyebrow' => self::text('Üst başlık', ['width' => 'third']),
                'title' => self::text('Başlık', ['width' => 'twothirds']),
                'lead' => self::area('Giriş paragrafı'),
                'content' => ['type' => 'richtext', 'label' => 'Metin', 'height' => 240],
                'ticks' => self::lines('İşaretli maddeler', ['add_label' => 'Madde ekle']),
                'side' => self::select('Yan alan', ['numbers' => 'Büyük rakamlar', 'image' => 'Görsel'], 'numbers', ['group' => 'media']),
                'numbers' => self::items('Rakamlar', 'Rakam', 'label', [
                    'value' => self::text('Değer', ['width' => 'quarter', 'placeholder' => '25']),
                    'unit' => self::text('Birim', ['width' => 'quarter', 'placeholder' => 'mm']),
                    'label' => self::text('Açıklama', ['width' => 'half']),
                ], ['group' => 'media', 'inline' => true, 'show_if' => ['side' => 'numbers']]),
                ...self::image('image', 'Görsel', ['group' => 'media', 'show_if' => ['side' => 'image']]),
                ...self::settings('white', null, 'genel-bakis'),
            ]),
            'equipment' => self::block('Donanımlar', 'ti-settings', 'product', 'Numaralı donanım kartları ve altta ek donanımlar.', [
                ...self::head(),
                'items' => self::items('Donanım kartları', 'Donanım', 'title', [
                    'title' => self::text('Ad'),
                    'text' => self::area('Açıklama'),
                    ...self::image(),
                    'fit' => self::select('Görsel yerleşimi', ['cover' => 'Alanı doldur', 'pad' => 'Kırpmadan sığdır'], 'cover', ['width' => 'half']),
                    'icon' => self::icon(['width' => 'half', 'help' => 'Yalnızca görselsiz kartta görünür.']),
                ], ['group' => 'items', 'thumb' => 'image']),
                'extras' => self::items('Ek donanımlar', 'Ek donanım', 'title', [
                    'tag' => self::text('Etiket', ['width' => 'third', 'placeholder' => 'Opsiyonel']),
                    'title' => self::text('Ad', ['width' => 'twothirds']),
                    'text' => self::area('Açıklama', ['rows' => 2]),
                    ...self::image(),
                    'contain' => ['type' => 'toggle', 'label' => 'Görseli kırpmadan sığdır', 'default' => false],
                ], ['group' => 'layout', 'thumb' => 'image']),
                ...self::settings('light', 'simple', 'donanimlar'),
            ]),
            'photo-steps' => self::block('Fotoğraflı adımlar', 'ti-stairs', 'product', 'Fotoğraflı, numaralı adımlar (sök, taşı, kur).', [
                ...self::head(),
                'items' => self::items('Adımlar', 'Adım', 'title', [
                    'tag' => self::text('Adım etiketi', ['width' => 'third', 'placeholder' => 'SÖK']),
                    'title' => self::text('Başlık', ['width' => 'twothirds']),
                    'text' => self::area('Metin', ['rows' => 2]),
                    'icon' => self::icon(['width' => 'half']),
                    ...self::image('image', 'Fotoğraf'),
                ], ['group' => 'items', 'thumb' => 'image']),
                ...self::settings('white', 'simple'),
            ]),
            'tech-specs' => self::block('Teknik özellikler', 'ti-table', 'product', 'Teknik tablo; yanda malzeme çubukları ya da öne çıkanlar; altta teknik çizim.', [
                ...self::head(),
                'caption' => self::text('Tablo başlığı', ['group' => 'items']),
                'rows' => self::items('Tablo satırları', 'Satır', 'label', [
                    'label' => self::text('Özellik', ['width' => 'third']),
                    'value' => self::text('Değer', ['width' => 'third']),
                    'note' => self::text('Küçük not', ['width' => 'third']),
                ], ['group' => 'items', 'inline' => true]),
                'side' => self::select('Tablonun yanında', ['ranges' => 'Malzeme çubukları', 'highlights' => 'Öne çıkanlar', 'none' => 'Boş'], 'highlights', ['group' => 'layout']),
                'side_title' => self::text('Yan alanın başlığı', ['group' => 'layout', 'show_if' => ['side' => ['ranges', 'highlights']]]),
                ...self::ranges(['group' => 'layout', 'show_if' => ['side' => 'ranges']]),
                'highlights' => self::items('Öne çıkan değerler', 'Değer', 'label', [
                    'value' => self::text('Değer', ['width' => 'third']),
                    'note' => self::text('Küçük not', ['width' => 'third']),
                    'label' => self::text('Özellik', ['width' => 'third']),
                ], ['group' => 'layout', 'inline' => true, 'show_if' => ['side' => 'highlights']]),
                'ticks' => self::lines('Maddeler', ['group' => 'layout', 'add_label' => 'Madde ekle', 'show_if' => ['side' => 'highlights']]),
                'buttons' => self::buttons('Butonlar', ['group' => 'layout', 'show_if' => ['side' => 'highlights']]),
                ...self::image('drawing', 'Teknik çizim (isteğe bağlı)', ['group' => 'media']),
                'drawing_layout' => self::select('Çizim yerleşimi', ['full' => 'Tek parça', 'split' => 'R-Pro çizimi (iki sütuna bölünür)'], 'full', ['group' => 'media']),
                'forms' => self::items('Çizimin açıklamaları', 'Açıklama', 'label', [
                    'label' => self::text('Kalın yazı', ['width' => 'half']),
                    'text' => self::text('Metin', ['width' => 'half']),
                ], ['group' => 'media', 'inline' => true]),
                ...self::settings('light', 'simple', 'teknik-ozellikler'),
            ]),
            'compare-table' => self::block('Karşılaştırma tablosu', 'ti-columns-3', 'product', 'Modelleri yan yana karşılaştıran tablo; satır ve sütunlar panelden eklenip silinir.', [
                ...self::head(),
                'table' => ['type' => 'table', 'label' => 'Tablo', 'group' => 'items', 'default' => [
                    'columns' => [['text' => 'Özellik', 'url' => ''], ['text' => 'Model 1', 'url' => ''], ['text' => 'Model 2', 'url' => '']],
                    'rows' => [['cells' => [['text' => '', 'style' => '', 'url' => ''], ['text' => '', 'style' => '', 'url' => ''], ['text' => '', 'style' => '', 'url' => '']]]],
                ]],
                'caption' => self::text('Tablo açıklaması (ekran okuyucular için)', ['group' => 'items']),
                'hint' => self::text('Tablonun altındaki not', ['width' => 'third']),
                'link_label' => self::text('Alt bağlantı yazısı', ['width' => 'third']),
                'link_url' => self::link('Alt bağlantı', ['width' => 'third']),
                'style' => self::select('Tablo tipi', ['wide' => 'Geniş (çok sütun)', 'small' => 'Dar (iki model)', 'list' => 'Model listesi'], 'wide', ['group' => 'settings', 'width' => 'half']),
                ...self::settings('white', 'simple'),
            ]),
            'material-ranges' => self::block('Malzeme kalınlıkları', 'ti-ruler-measure', 'product', 'Malzemelere göre kalınlık aralığı çubukları.', [
                ...self::head(),
                ...self::ranges(['group' => 'items']),
                ...self::settings('white'),
            ]),
            'trust-cards' => self::block('Kalite ve güven kartları', 'ti-shield-check', 'product', 'İkonlu kısa kartlar (test, CE, garanti…).', [
                ...self::head(),
                'items' => self::items('Kartlar', 'Kart', 'title', [
                    'icon' => self::icon(['width' => 'third']),
                    'title' => self::text('Başlık', ['width' => 'twothirds']),
                    'text' => self::area('Metin', ['rows' => 2]),
                ], ['group' => 'items']),
                'compact' => ['type' => 'toggle', 'label' => 'Üç kartlık düzen', 'default' => false, 'group' => 'settings'],
                ...self::settings('white', 'simple'),
            ]),
            'video-card' => self::block('Video tanıtımı', 'ti-brand-youtube', 'product', 'Tıklayınca oynayan YouTube videosu ve yanında açıklama.', [
                ...self::head(),
                'youtube' => self::text('YouTube bağlantısı ya da kimliği', ['format' => 'video-url', 'width' => 'half']),
                'video_title' => self::text('Video adı', ['width' => 'half']),
                'duration' => self::text('Süre', ['width' => 'half', 'placeholder' => '1:15']),
                ...BlockDefinitions::image('image', 'Kapak görseli (boşsa YouTube kapağı)'),
                ...self::settings('light', null, 'video'),
            ]),
            'guide-cards' => self::block('Seçim rehberi', 'ti-directions', 'product', 'İhtiyaca göre model öneren kartlar.', [
                ...self::head(),
                'items' => self::items('Kartlar', 'Kart', 'answer', [
                    'question' => self::area('İhtiyaç', ['rows' => 2]),
                    'answer' => self::text('Önerilen model'),
                    'text' => self::area('Açıklama', ['rows' => 2]),
                    'link_label' => self::text('Bağlantı yazısı', ['width' => 'half']),
                    'url' => self::link('Bağlantı', ['width' => 'half']),
                ], ['group' => 'items']),
                ...self::settings('white', 'simple'),
            ]),
        ];
    }
}
