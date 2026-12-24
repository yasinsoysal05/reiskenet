<?php

namespace App\Support\Blocks;

/**
 * Reiskenet v3 tasarımının bölümleri. Şablonlar: resources/views/site/blocks/{tip}.blade.php
 *
 * - Tasarım bölümleri (sayfa başlıkları, tanıtım bölümleri, tablolar, SSS…): alanlı bloklar, bkz. DesignBlocks.
 * - html: hazır blokların karşılamadığı durumlar için ham HTML.
 * - Buradaki diğer bloklar veriden çizilen bölümlerdir: ürün kartları ürünler modülünden, blog listeleri yazılardan, form ürün listesi
 *   ürünlerden ve iletişim bilgileri Ayarlar › Genel'den gelir.
 */
class ReisBlocks
{
    public const ALL_MODULES = ['pages', 'products', 'product_categories', 'posts'];

    public static function all(): array
    {
        $D = BlockDefinitions::class;
        $sectionModules = ['pages', 'products', 'product_categories'];

        return DesignBlocks::all() + [
            'html' => [
                'name' => 'HTML bölümü (gelişmiş)',
                'icon' => 'ti ti-code',
                'description' => 'Hazır bölümlerin karşılamadığı durumlar için ham HTML kodu. Sınıf adlarını (section, container, reveal…) koruyun.',
                'category' => 'advanced',
                'modules' => self::ALL_MODULES,
                'fields' => [
                    'label' => ['type' => 'text', 'label' => 'Panelde görünen ad (isteğe bağlı)', 'placeholder' => 'ör. Sayfa başlığı, Neden REİS?, SSS'],
                    'html' => ['type' => 'code', 'label' => 'HTML', 'rows' => 18],
                ],
            ],
            'rich-text' => [
                'name' => 'Metin',
                'icon' => 'ti ti-align-left',
                'description' => 'Zengin metin (başlık, paragraf, liste, görsel). Blog yazısının gövdesi ve yasal metinler için.',
                'category' => 'article',
                'modules' => self::ALL_MODULES,
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Başlık (isteğe bağlı)'],
                    'content' => ['type' => 'richtext', 'label' => 'Metin'],
                ],
            ],
            'product-cards' => [
                'name' => 'Ürün kartları',
                'icon' => 'ti ti-layout-grid',
                'description' => 'Bir kategorinin ürünleri, tasarımdaki görselli kartlarla (üzerine gelince kısa açıklama). Ürün eklendikçe kendiliğinden güncellenir.',
                'category' => 'listing',
                'modules' => $sectionModules,
                'fields' => [
                    'style' => ['type' => 'select', 'label' => 'Kart tipi', 'default' => 'tile', 'options' => ['tile' => 'Görsel kart (ürün listeleri)', 'card' => 'Bilgi kartı (benzer ürünler: açıklama + etiketler)'], 'group' => 'settings'],
                    'eyebrow' => ['type' => 'text', 'label' => 'Üst başlık', 'width' => 'half'],
                    'title' => ['type' => 'text', 'label' => 'Başlık', 'width' => 'half'],
                    'text' => ['type' => 'textarea', 'label' => 'Açıklama', 'rows' => 2],
                    'category' => ['type' => 'select', 'label' => 'Kategori', 'options' => 'product_categories', 'width' => 'half', 'help' => 'Ürün sayfasında kullanılırsa o ürün listeden çıkarılır (benzer ürünler).'],
                    'products' => ['type' => 'multiselect', 'label' => 'Elle seçilen ürünler (isteğe bağlı)', 'options' => 'products', 'group' => 'items', 'help' => 'Seçim yapılırsa kategori yerine yalnızca bu ürünler, seçtiğiniz sırayla gösterilir.'],
                    'columns' => ['type' => 'select', 'label' => 'Sütun', 'options' => ['2' => '2', '3' => '3', '4' => '4'], 'default' => '3', 'width' => 'half'],
                    'link_label' => ['type' => 'text', 'label' => 'Sağ üst bağlantı metni', 'width' => 'half', 'placeholder' => 'ör. Kategoriyi aç'],
                    'link_url' => ['type' => 'link', 'label' => 'Bağlantı', 'width' => 'half'],
                    'background' => ['type' => 'select', 'group' => 'settings', 'label' => 'Zemin', 'options' => ['light' => 'Açık gri', 'white' => 'Beyaz'], 'default' => 'light', 'width' => 'half'],
                    'cta_eyebrow' => ['type' => 'text', 'label' => 'Son kart: üst yazı', 'group' => 'settings', 'width' => 'half', 'help' => 'Izgaranın sonuna bağlantı kartı ("Hangi model size uygun?"). Başlık boşsa gösterilmez.'],
                    'cta_title' => ['type' => 'text', 'label' => 'Son kart: başlık', 'group' => 'settings', 'width' => 'half'],
                    'cta_text' => ['type' => 'text', 'label' => 'Son kart: metin', 'group' => 'settings'],
                    'cta_link_label' => ['type' => 'text', 'label' => 'Son kart: bağlantı yazısı', 'group' => 'settings', 'width' => 'half'],
                    'cta_url' => ['type' => 'link', 'label' => 'Son kart: bağlantı', 'group' => 'settings', 'width' => 'half'],
                    'anchor' => $D::anchor(),
                    'heading_id' => ['type' => 'text', 'group' => 'settings', 'label' => 'Başlık kimliği', 'hidden' => true],
                ],
            ],
            'contact-form' => [
                'name' => 'Bilgi / servis formu',
                'icon' => 'ti ti-mail',
                'description' => 'Sayfa sonundaki iletişim bölümü: solda metin ve iletişim bilgileri, sağda form. Gelen talepler Formlar ekranına düşer.',
                'category' => 'cta',
                'modules' => $sectionModules,
                'unique' => true,
                'fields' => [
                    'variant' => ['type' => 'select', 'label' => 'Form', 'options' => ['contact' => 'Bilgi / teklif formu', 'full' => 'İletişim formu (şehir ve firma alanlı)', 'service' => 'Servis talep formu (dosya ekli)'], 'default' => 'contact'],
                    'eyebrow' => ['type' => 'text', 'label' => 'Üst başlık', 'width' => 'half', 'default' => 'Bilgi alın'],
                    'title' => ['type' => 'text', 'label' => 'Başlık', 'width' => 'half'],
                    'text' => ['type' => 'textarea', 'label' => 'Açıklama', 'rows' => 3],
                    'message_placeholder' => ['type' => 'text', 'label' => 'Mesaj kutusundaki örnek yazı', 'width' => 'half'],
                    'other_option' => ['type' => 'text', 'label' => 'Ürün listesindeki son seçenek', 'width' => 'half', 'placeholder' => 'ör. Emin değilim, öneri istiyorum'],
                    'note' => ['type' => 'text', 'label' => 'Gönder butonu yanındaki not', 'width' => 'half'],
                    'success' => ['type' => 'text', 'label' => 'Gönderim sonrası mesaj', 'width' => 'half'],
                    'whatsapp_text' => ['type' => 'text', 'group' => 'settings', 'label' => 'WhatsApp hazır mesajı (boşsa genel mesaj)'],
                    'extra_links' => ['type' => 'repeater', 'group' => 'settings', 'label' => 'Ek iletişim bağlantıları', 'item_label' => 'label', 'add_label' => 'Bağlantı ekle', 'inline' => true, 'fields' => [
                        'label' => ['type' => 'text', 'label' => 'Metin', 'width' => 'third'],
                        'url' => ['type' => 'link', 'label' => 'Link', 'width' => 'third'],
                        'icon' => ['type' => 'select', 'label' => 'İkon', 'options' => ['arrow' => 'Ok', 'telegram' => 'Telegram', 'phone' => 'Telefon', 'mail' => 'E-posta'], 'default' => 'arrow', 'width' => 'third'],
                    ]],
                    'link_label' => ['type' => 'text', 'group' => 'settings', 'label' => 'Alt bağlantı metni', 'width' => 'half'],
                    'link_url' => ['type' => 'link', 'group' => 'settings', 'label' => 'Alt bağlantı', 'width' => 'half'],
                    'anchor' => $D::anchor('iletisim'),
                ],
            ],
            'blog-list' => [
                'name' => 'Blog listesi',
                'icon' => 'ti ti-news',
                'description' => 'Bu dildeki yayında blog yazıları: en yenisi öne çıkan kart, diğerleri sayfalı ızgara.',
                'category' => 'listing',
                'modules' => ['pages'],
                'unique' => true,
                'fields' => [
                    'per_page' => ['type' => 'number', 'label' => 'Sayfa başına yazı', 'default' => 10, 'min' => 3, 'max' => 60, 'width' => 'half'],
                    'featured' => ['type' => 'toggle', 'label' => 'İlk yazı öne çıkan kart olsun', 'default' => true],
                ],
            ],
            'blog-latest' => [
                'name' => 'Son blog yazıları',
                'icon' => 'ti ti-article',
                'description' => 'Ana sayfadaki "Kenet çatı rehberleri" bölümü: seçilen yazılar, seçilmezse en yeni yazılar.',
                'category' => 'listing',
                'modules' => $sectionModules,
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Üst başlık', 'width' => 'half', 'default' => 'Blog'],
                    'title' => ['type' => 'text', 'label' => 'Başlık', 'width' => 'half'],
                    'link_label' => ['type' => 'text', 'label' => 'Buton metni', 'width' => 'half', 'default' => 'Tüm yazılar'],
                    'link_url' => ['type' => 'link', 'label' => 'Buton linki', 'width' => 'half'],
                    'posts' => ['type' => 'posts', 'label' => 'Gösterilecek yazılar (isteğe bağlı)', 'help' => 'Boş bırakılırsa en yeni yazılar gösterilir.'],
                    'count' => ['type' => 'number', 'label' => 'Yazı sayısı (seçim yoksa)', 'default' => 3, 'min' => 1, 'max' => 9, 'width' => 'half'],
                ],
            ],
            'gallery' => [
                'name' => 'Resim galerisi',
                'icon' => 'ti ti-photo',
                'description' => 'Tıklayınca büyüyen fotoğraf ızgarası.',
                'category' => 'gallery',
                'modules' => $sectionModules,
                'fields' => [
                    'items' => ['type' => 'repeater', 'label' => 'Fotoğraflar', 'item_label' => 'alt', 'item_name' => 'Fotoğraf', 'thumb' => 'image', 'add_label' => 'Fotoğraf ekle', 'bulk' => 'image', 'bulk_label' => 'Toplu yükle', 'fields' => [
                        ...$D::image('image', 'Fotoğraf'),
                        'alt' => ['type' => 'text', 'label' => 'Alternatif metin (boşsa genel açıklama)'],
                    ]],
                ],
            ],
            'videos' => [
                'name' => 'Video galerisi',
                'icon' => 'ti ti-brand-youtube',
                'description' => 'YouTube videoları; tıklayınca pencerede oynar.',
                'category' => 'gallery',
                'modules' => $sectionModules,
                'fields' => [
                    'items' => ['type' => 'repeater', 'label' => 'Videolar', 'item_label' => 'title', 'item_name' => 'Video', 'thumb' => 'image', 'add_label' => 'Video ekle', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Başlık', 'width' => 'half'],
                        'youtube' => ['type' => 'text', 'label' => 'YouTube bağlantısı ya da kimliği', 'format' => 'video-url', 'width' => 'half'],
                        ...$D::image('image', 'Kapak görseli (boşsa YouTube kapağı)'),
                        'is_short' => ['type' => 'toggle', 'label' => 'Dikey video (Shorts)', 'default' => false],
                    ]],
                ],
            ],
        ];
    }
}
