# REİS Kenet — Web Sitesi ve Yönetim Paneli

reiskenet.com.tr için Laravel 10 tabanlı içerik yönetim sistemi. Ön yüz `reiskenet-v3` tasarım paketinden
birebir taşındı; yönetim paneli (Vuexy) ekibin kendi framework'ünden gelir.

- **Çoklu dil:** diller panelden eklenir (Ayarlar › Diller), arayüz metinleri panelden çevrilir (Ayarlar › Dil Metinleri).
  Sayfalar, blog yazıları, ürünler ve ürün kategorileri dil başına ayrı kayıttır ve birbirine bağlıdır.
- **Ürünler modülü:** ürün kategorileri + ürünler (galeri, video, teknik özellikler, rozetler, broşür, benzer ürünler, blok içerik).
- **Blog**, **sayfalar** (blok editörü), **menüler**, **formlar** (bilgi / iletişim / servis talebi, dosya ekli), site haritası, 301 yönlendirmeler.

## Kurulum

```bash
composer install
cp .env.example .env && php artisan key:generate   # DB_DATABASE, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan migrate:fresh --seed                    # diller, ayarlar, ürünler, sayfalar, blog, menüler
php artisan storage:link
php artisan serve                                   # http://127.0.0.1:8000 · panel: /admin
```

`ADMIN_PASSWORD` boş bırakılırsa seeder rastgele bir şifre üretip konsola yazar.

Adresler: Türkçe önek yok (`/urunler/...`), İngilizce `/en/...`, Almanca `/ger/...` (önekler panelden değişir).

## Tasarımdan içerik üretme

Tasarım paketi güncellenirse seed verisi yeniden üretilebilir:

```bash
python3 -I tools/import_design.py /yol/reiskenet-v3   # → database/seeders/data/reiskenet/*.json
php artisan migrate:fresh --seed
```

Ayrıntılı mimari notları: [CLAUDE.md](CLAUDE.md).
