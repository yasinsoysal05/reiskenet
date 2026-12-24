<?php

namespace App\Support\Blocks;

/**
 * Blok editörünün tüm blok tipleri — alanlar buradan okunur, admin formu bu şemadan otomatik üretilir.
 *
 * Tanımlar DesignBlocks (tasarımın alanlı bölümleri) ve ReisBlocks (veriden çizilen bölümler) dosyalarındadır. Yeni blok = tanım +
 * resources/views/site/blocks/{tip}.blade.php.
 *
 * Alan tipleri: text, textarea, code (eş aralıklı kod / HTML alanı: dosya yükle-indir + belge denetimi), richtext, image, video, audio, file, link, select, multiselect, posts (yazı seçici: kimlik listesi), icon, number, toggle,
 * table (sütun + satır ızgarası: {columns: [{text, url}], rows: [{cells: [{text, style, url}]}]}),
 * list (metin listesi), repeater (alt alanlı tekrar eden öğeler), blocks (iç içe blok listesi; sitede BlockService::renderNested ile çizilir).
 * image alanı görsel kütüphanesi kaydının kimliğini (medias.id) saklar; dosya yolu da geçerlidir (Site::media ikisini de çözer).
 * Ortak anahtarlar: label, default, help, placeholder, rows, width (full|half|third|quarter|twothirds),
 * options (select / multiselect; 4 ve daha az kısa seçenek düğme grubu olarak çizilir; "post_categories", "products" gibi
 * bir anahtar verilirse seçenekler BlockService::resolveOptions ile veritabanından gelir), group (sekme, bkz. groups()),
 * show_if (['alan' => değer] — alan yalnızca koşul sağlanınca görünür), min/max/suffix (number).
 * Repeater/list: fields (alt alanlar), item_label + item_fallback (öğe başlığı), item_name (boş başlık yerine), item_badge (başlık yanındaki etiket),
 * thumb (öğe başlığındaki küçük görsel alanı), add_label, min, max, inline (kısa öğeler kart yerine tek satır),
 * bulk (+ bulk_label: bu görsel alanına çoklu dosya yükleyip her dosyaya bir öğe açar).
 * richtext: height (düzenleyici yüksekliği, px). Metin alanı: suggest (aynı listedeki diğer öğelerin değerlerini önerir), format = 'video-url' (YouTube/Vimeo tanır).
 *
 * modules: pages | posts | products | product_categories
 * unique: içerik başına en fazla bir kez eklenebilir.
 */
class BlockDefinitions
{
    public static function all(): array
    {
        return ReisBlocks::all();
    }

    /**
     * Görsel alanı. Editörde tek bir denetim olarak gösterilir: büyük önizleme, boyut ve çözünürlük uyarısı,
     * alt metin, odak noktası. Eş alanlar ("{anahtar}_alt", "{anahtar}_focus") otomatik eklenir ve gizlidir.
     *
     * Seçenekler ($o): group, width, help, show_if, default
     *   ratio     — "16:9" gibi hedef oran; önizleme ve kırpma kılavuzu bu orana göre çizilir
     *   min_width — önerilen en düşük genişlik (px); küçük görselde uyarı verilir
     *   alt       — true: bölüme özel alt metin alanı ("{anahtar}_alt"); ya da eş alanın adı. Yoksa kütüphanedeki alt metin kullanılır.
     *   focus     — true: odak noktası ("{anahtar}_focus", "yatay% dikey%"); ya da eş alanın adı. Kırpılan fotoğrafta görünecek bölge.
     */
    public static function image(string $key, string $label, array $o = []): array
    {
        $field = ['type' => 'image', 'label' => $label] + array_intersect_key($o, array_flip(['group', 'width', 'help', 'show_if', 'default', 'ratio', 'min_width', 'required']));
        $companions = [];
        foreach (['alt' => ['_alt', 'Alt metin'], 'focus' => ['_focus', 'Odak noktası']] as $option => [$suffix, $name]) {
            if (empty($o[$option])) {
                continue;
            }
            $companion = is_string($o[$option]) ? $o[$option] : $key.$suffix;
            $field[$option] = $companion;
            $companions[$companion] = ['type' => 'text', 'label' => $name, 'hidden' => true] + array_intersect_key($o, array_flip(['group']));
        }

        return [$key => $field] + $companions;
    }

    public static function anchor(string $default = ''): array
    {
        return ['type' => 'text', 'group' => 'settings', 'label' => 'Bölüm kimliği (#bağlantı)', 'width' => 'half', 'default' => $default, 'help' => 'Menüdeki /sayfa#kimlik bağlantıları bu bölüme kayar.'];
    }

    /** Blok formundaki sekme adları (alanların 'group' anahtarı; tanımsızsa "İçerik"). */
    public static function groups(): array
    {
        return [
            'content' => 'İçerik',
            'media' => 'Görseller',
            'items' => 'Öğeler',
            'buttons' => 'Butonlar',
            'layout' => 'Düzen',
            'settings' => 'Ayarlar',
            'form' => 'Form',
        ];
    }

    /**
     * "Bölüm ekle" penceresindeki hazır düzenler: bir blok tipi + hazır ayar / örnek içerik. Seçilince bölüm bu verilerle eklenir.
     *
     * @return list<array{name: string, description: string, icon: string, type: string, data: array}>
     */
    public static function presets(): array
    {
        return [];
    }

    /** Admin "blok ekle" penceresindeki grup başlıkları. */
    public static function categories(): array
    {
        return [
            'header' => 'Sayfa başı',
            'product' => 'Ürün bölümleri',
            'content' => 'Tanıtım bölümleri',
            'listing' => 'Otomatik listeler',
            'article' => 'Metin',
            'gallery' => 'Galeri',
            'cta' => 'Çağrı, iletişim ve form',
            'advanced' => 'Gelişmiş',
        ];
    }
}
