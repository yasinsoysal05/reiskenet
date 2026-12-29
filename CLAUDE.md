# CLAUDE.md

Bu dosya, bu depoda çalışan Claude Code (claude.ai/code) için yol göstericidir.

## Bu proje ne

**REİS Kenet Teknolojileri** (reiskenet.com.tr: çatı kenet makineleri, rulo açıcılar, kenet çatı el aletleri) için
içerik yönetim sistemi ve site. Laravel 10 + MySQL/MariaDB; yönetim paneli (Vuexy) ekibin kendi framework'ünden gelir,
ön yüz `reiskenet-v3` tasarım paketinden (statik HTML, TR/EN/DE) birebir taşındı.

**Tasarım şartnamedir.** Ön yüz şablonları tasarımdaki HTML'i (sınıf adları, sıralama, metinler) aynen üretir; CSS / JS
dosyaları değiştirilmeden `public/site/` altındadır (`css/site.css`, `css/inner.css`, `js/*.js`, görseller `img/`,
broşürler `dokuman/`). Bir bölümü değiştirirken tasarım dosyasıyla karşılaştırın.

## Yerel geliştirme

- PHP 8.2+, MySQL 8 / MariaDB. `.env`: `DB_DATABASE`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` (boşsa seeder rastgele şifre üretip konsola yazar).
- Sıfırdan kurulum: `php artisan migrate:fresh --seed`. Şema: `database/schema/mysql-schema.sql` (framework'ün birleştirilmiş şeması) + `database/migrations/2026_12_21_*` (Reiskenet değişiklikleri: dil önek/durum, `translations`, ürün tabloları, form alanları, blog alanları). Yeni şema değişikliği = yeni migration.
- `DatabaseSeeder`: diller (tr temel, en, de), adres önekleri (`paths`), ayarlar, modüller, sosyal medya, yönetici, ardından **`ReisSeeder`**: site ayarları, ürün kategorileri, ürünler, blog yazıları, sayfalar, menüler, 301 yönlendirmeler, arayüz çevirileri. Görseller `public/site/img`'den `storage/app/public/uploads/reis` altına kopyalanıp medya kütüphanesine kaydedilir.
- Seed verisi `database/seeders/data/reiskenet/*.json` tasarım paketinden üretilir: `python3 -I tools/import_design.py <reiskenet-v3 klasörü>`. `ui-strings.json` elle yazılmış EN/DE arayüz metinleridir (sözlükte olmayanlar).
- Tasarımda çift tıklayınca (file://) stil yüklenmez: sayfalar `/assets/...` mutlak yolu kullanır; tasarımı bir sunucuyla açın.

## Mimari

**Ön yüz** `App\Http\Controllers\App\SiteController` (`/` ve `/{path}` yakalayıcı, `page.cache` ara katmanı). Adres çözümü `Locales::resolve($dil, $yol)`:
sayfa → ürün kategorisi → ürün → blog yazısı; yoksa `not_found` tipindeki sayfa 404 ile çizilir (`errors/404` da onu kullanır).
Görünümler: `site/layout`, `site/pages/{page,product,post}`, `site/partials/*`, bloklar `site/blocks/{tip}`.

**Adresler** (önekler **Ayarlar › Kalıcı Bağlantılar**, dil başına `paths` tablosu):
- TR (önek yok): `/urunler` (tip `product_list`), kategori `/urunler/{kategori}`, ürün `/urunler/{kategori}/{ürün}` (ürün öneki `urunler/{category}` yer tutuculu), blog `/blog/{yazı}`.
- EN `/en/...`, DE `/de/...` (dil öneki `languages.prefix`; tasarım verisi `/ger` kullanır, seed sonunda `LanguagePrefix::german()` çevirir ve ürün adreslerinin sonundaki `-ger` ekini kaldırır): kategori `/en/{kategori}` (boş önek), ürün `/en/product/{ürün}`.
- Eski adresler `redirects` tablosundan 301 (`CheckRedirectUrl`).

**Diller (panelden):** `languages` (`language_code`, `prefix`, `locale`, `flag`, `is_active`, `order`, `base`) — **Ayarlar › Diller** (`AdminLanguageController`): yeni dil eklenince adres önekleri kopyalanır (panel bayrağı `public/images/langs/{kod}.svg`, yoksa kod yazılır); temel dil değiştirilebilir. `App\Support\Locales` tek kaynak (önek, `alternates()` = dil seçici + hreflang, `fromPrefix()`, `resolve()`).
Arayüz metinleri Türkçe yazılır `__('...')`; çevirileri **Ayarlar › Dil Metinleri** (`translations` tablosu, `AdminTranslationController`, anahtar listesi `App\Support\TranslationKeys` görünümleri tarar). `App\Support\DatabaseTranslationLoader` veritabanı çevirilerini `lang/*.json`'ın üzerine koyar (`translation.loader` **`extend` ile** bağlanır: TranslationServiceProvider ertelenmiş olduğundan `singleton` ezilir). İçerik (sayfa / yazı / ürün / kategori) dil başına ayrı kayıttır, `language_connection_id` ile bağlıdır; düzenleme ekranındaki dil çubuğu "… sürümünü oluştur" ile TASLAK kopya açar (`App\Support\LanguageVersions`).

**Blog yazısının dili:** `posts.language_code` yazının hangi dilin blogunda durduğudur; metin başka dildeyse `body_lang` girilir (`Post::inOwnLanguage()` / `inOtherLanguage()`). Panel listesi varsayılan olarak yalnızca kendi dilinde yazılanları gösterir, diğerleri "Yazı dili" süzgecindedir.

**Yalnızca blogu olan diller:** fr, ru, hr (`blog-languages.json`) ana sayfasız, yalnızca `post_list` sayfasıyla açıktır. `Locales::hasHome()` yanlışsa menü, ürün ve iletişim bağlantıları `Locales::fallback()` diline (İngilizce) gider, `/fr` blog listesine 302 olur. `ForeignPosts` başka dilin blogundaki yazıyı kendi diline taşır, aynı metnin kopyalarını 301 ile birleştirir, çevirileri `language_connection_id` ile bağlar (seed ve `2026_12_25_100000` / `130000` migration'ları); panelden kapatılmış dili açmaz, yazılarını yerinde bırakır.

**Eski siteden gelenler:** PDF'ler `public/site/dokuman` altında, eski adresleri `old-files.json`; tasarımdan sonra yayımlanan yazılar `old-posts.json` (`OldSitePosts`). İkisini de seed ve migration'lar ekler; tasarım paketinden üretilmezler.

**Ürünler modülü:** `product_categories` + `products` (`App\Models\{ProductCategory,Product}`), panel `AdminProductCategoryController`, `AdminProductController` (liste, oluştur, düzenle, çoğalt, sil; yetki `AdminProductPolicy`). Ürün formunda yalnızca kayıt bilgileri vardır: ad, kısa ad, adres, kategori, sıra / durum, kart ve menü bilgileri (`cover_image_id`, kart metni, menü notu `245 kg · 9 m/dk` → kartlarda çip), SEO. Sayfada görünen her şey blok editöründedir; üst alan (görseller, YouTube videosu, özet, öne çıkan değerler, rozetler, broşür, not) sabit `product-hero` bloğudur (`Product::hero()`, `$product->summary` bu bloktan okunur), benzer ürünler `product-cards` bloğunda seçilir. Ürün sayfası şablonu `site/pages/product` yalnızca blokları ve mobil alt çubuğu çizer.
**Görseller kütüphane kimliğiyle saklanır:** ürün / kategori görselleri ve blok editöründe seçilen her görsel `medias.id`'dir (`Site::media()` kimliği de yolu da çözer; elle girilen dış adres yol olarak kalır). Yolu kimliğe `App\Support\MediaLibrary` çevirir; formda tek görsel alanı `<x-admin.media.library-image>`.

**Blok editörü:** içerik JSON `blocks` (`[{id,type,data}]`). Şemalar `app/Support/Blocks/`: `DesignBlocks` (tasarımın alanlı bölümleri: sayfa başlıkları, genel bakış, donanımlar, teknik tablo, karşılaştırma, SSS, çağrı bandı… 32 tip), `ReisBlocks` (veriden çizilenler: `product-cards`, `contact-form`, `blog-list`, `blog-latest`, `gallery`, `videos`; ayrıca `rich-text` ve ham `html`), `BlockDefinitions` (alan tipleri, gruplar). Şablonların ortak parçaları `Blocks\Ui` ve `site/partials/{section-head,breadcrumb,header-stats,material-bars}`. İçerik panelde alan alan düzenlenir; `html` yalnızca hazır bölümlerin karşılamadığı durum içindir, yeni bölüm gerekiyorsa `DesignBlocks`'a tip eklenir. Telefon / e-posta / WhatsApp butonları numarayı Ayarlar'dan alır.
`HtmlBlockConverter` tasarımın HTML'ini bu bloklara çevirir (seed'de ve `2026_12_22_100000` migration'ında çalışır): yeni bloğu çizip özgün HTML'le karşılaştırır, birebir değilse HTML bırakır. Bir blok şablonunun HTML'i değişirse seed'deki dönüşüm de etkilenir: `migrate:fresh --seed` çıktısında "0 bölüm HTML olarak kaldı" görünmelidir. Bloklar sayfa şablonunun içinde çizilir ki `@push('after_main')` / `@pushOnce('scripts')` layout'taki `@stack`'e ulaşsın.

**Menüler** (`menus`, `AdminMenuController`, konumlar `Menu::LOCATIONS`): öğe ya bağlantıdır (`type=link`, `url`) ya da ürün / kategori kaydına bağlıdır (`type=product|product_category`, `item_id`): ad (başlık boşsa), adres ve görsel kayıttan gelir, taslak / silinmiş kayıt sitede gizlenir. `primary` iki seviyelidir (alt öğeler `mnav__links`; ürünler öğesinin altı `mega`dan gelir); Ana Sayfa ve galeri alt öğelerini `App\Support\PrimaryMenu` ekler (seed + migration). `mega` konumu görselli ürün panelidir (kategoriler → ürünler, `SiteNavigation::megaMenu()`): dil başına kaydedilir, hiç kaydedilmemişse otomatik liste; kategoride `auto_children` = ürünler otomatik (`show_in_menu` + sıra), değilse elle seçilenler.

**Footer:** **Ayarlar › Footer** görsel düzenleyicisi (`App\Support\FooterLayout`, dil başına bir `footers` kaydı, JSON): 1-6 sütun (genişlik, hizalama, sıra), sütun içerikleri (`WIDGETS`: logo, yazı, menü, ürünler, iletişim, sosyal medya), büyük yazı, alt satır, renkler. Kayıt yoksa tasarımın düzeni çizilir (yazılar `Site::FOOTER`, bağlantılar `menus` tablosundaki `footer` / `legal`). Şablon `site/partials/footer`, ek stil `css/footer.css` (tasarım dosyası değildir), panel `public/assets/js/footer-editor.js`.

**Formlar:** `contact-form` bloğu (`contact` = bilgi formu, `full` = şehir + firma alanlı iletişim formu, `service` = servis talebi + 2 dosya eki) → `POST /form/{contact|service}` (`FormController`: bal tuzağı, hız sınırı 5/10 dk, doğrulama, ekler `local` diskte `form-uploads/` — herkese açık değil, panelden indirilir). Ürün açılır listesini `site.js` kurar; düzeltmeleri (tekerlek, konum, geri tuşu) `js/form-select.js`'tedir (tasarım dosyası değildir). Açılır menünün düzeltmeleri `css/menu.css`'te, diğer yerleşim düzeltmeleri `css/fixes.css`'te, davranış düzeltmeleri (kart bağlantısı, telefonda giriş videosu) `js/fixes.js`'tedir. Kayıtlar **Formlar** (`contacts`: `company`, `language_code`, `meta`: ürünler, şehir, seri no, ekler, KVKK onayı); yönetici bildirimi `NewContact`.

**Sayfa tipleri** (`AdminPageController::TYPES`): `home`, `standard`, `product_list`, `post_list`, `not_found`. Özel tipler dil başına birer tanedir.

**Saatler:** veritabanında UTC, panelde ve bildirimlerde `Site::TIMEZONE` (Europe/Istanbul) ile gösterilir; panelden girilen tarih bu dilimde okunur.

**Diğer:** `App\Support\Site` (ayarlar, iletişim, WhatsApp, logolar, dil başına ayarlar `Site::LOCALIZED`), `SiteNavigation` (menüler, ürün menüsü), `PageCache` (ziyaretçi sayfa önbelleği, yalnızca production), `ImageVariants` (`/storage/v/{genişlik}/…` WebP sürümleri), `MediaProcessor` (yüklemede küçültme / küçük resim), site haritası `/sitemap.xml` + `/sitemap-{dil}.xml`. Silinen içerik **Çöp Kutusu**'na gider.

**Yapılandırılmış veri (schema.org):** `App\Support\StructuredData` kayıttan üretir (firma, konum yolu, ürün, kategori, blog, SSS); şablona ya da kayda sabit JSON yazılmaz. Paneldeki `schema` alanı ektir: aynı tipte düğüm üretilenin yerine geçer, VideoObject düğümleri burada durur (videosu sayfada yoksa basılmaz). Yazının `datePublished` değeri `posts.published_at`'tir; tasarımla gelen yazılarda boştur (gerçek tarih bilinmiyor), panelde tarih değiştirilince dolar.

**Görsel boyutları:** şablonda `<img>` için `ImageVariants::attributes($src, $sizes)` ya da `Ui::img(..., ['sizes' => ...])` `srcset` basar (`uploads` ve `site/img`; sürümler ilk istekte ya da `images:variants` ile üretilir). `src`'si JS ile değişen (ürün galerisinin ana görseli) ve aynı dosyayı video posteri olarak da kullanan görsele `srcset` verilmez. Galeri penceresi özgün görseli `js/gallery-full.js` ile açar. `HtmlBlockConverter` karşılaştırırken `srcset`'i kapatır.

**Tek alan adı:** `RedirectToCanonicalHost` www'li / www'suz adresi `APP_URL`'dekine 301 yönlendirir.

**Adres değişimi:** sayfa, ürün, kategori ya da yazının adresi panelden değişince eski adres `Redirect::moved()` ile 301 olur; yeni içerik açılırken o adresteki eski yönlendirme `Redirect::release()` ile kalkar. Dil öneki panelden değişince `LanguagePrefix::change()` eski öneki (`/ger/*` → `/de/*`) 301 ile yönlendirir, içerikteki bağlantıları çevirir. `CheckRedirectUrl` art arda gelen kayıtları tek 301'de birleştirir. **404 / 403 / 419 / 429:** dilin kendi 404 sayfası yoksa Türkçe sayfa o dilin metinleriyle (`lang/{dil}.json`) çizilir; diğerleri `site/pages/error`.

**Yetkiler** (`app/Policies`): editör yalnızca kendi kayıtlarını düzenler / siler; ayarları yönetici (admin) ve site sahibi kaydeder; yönetici site sahibinin hesabına dokunamaz, kimse kendi rolünü değiştiremez. Panele yeni uç eklerken `$this->authorize(...)` çağırın.

## Komutlar

- `php artisan blocks:convert-html [--dry-run]` — kalan HTML bölümlerini alanlı bloklara çevirir (eski içerik `storage/app/backups`).
- `php artisan site:isit` — site haritasındaki sayfaları isteyip önbelleği ısıtır.
- `php artisan media:optimize` — medya küçük resimlerini üretir.
- `php artisan images:variants` — görsel sürümlerini önceden üretir.

## Dağıtım

`composer install --no-dev`, `.env`, `php artisan migrate --force` (ilk kurulumda `--seed`), `php artisan storage:link`,
`php artisan optimize && php artisan view:cache`. Şablon değişikliğinden sonra `php artisan cache:clear` (sayfa önbelleği).
Sunucu bilgileri ve `.env` depoya girmez.

## Kurallar

- Ön yüz metinleri Türkçe yazılır, `__()` içinde; çevirisi panelden (Dil Metinleri) ya da `ui-strings.json` ile seed'den.
- Tasarımın CSS / JS dosyaları değiştirilmez; yeni görünüm gerekiyorsa tasarımdaki sınıflar kullanılır.
- Panel dışı yazımlarda slug kaydı içerikten önce oluşturulur (gözlemciler `assignToSlug` çağırır).
- Gizli bilgi (veritabanı şifresi, API anahtarı) depoya yazılmaz.
