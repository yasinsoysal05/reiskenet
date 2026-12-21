<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Google Analytics yanıtlarını "bayat da olsa anında" servis eder.
 *
 * spatie/laravel-analytics yanıtları 24 saat önbelleğe alıyor, ama süre
 * dolduğunda bedeli o isteği yapan kullanıcı ödüyor. Sunucuda ölçülen soğuk
 * maliyet çağrı başına 336-1454 ms; tek bir admin sayfasında 4 çağrı
 * ~2.6 saniye ediyordu.
 *
 * Burada iki katman var: uzun ömürlü bir kopya (14 gün) anında döndürülür,
 * tazeleme ise yanıt istemciye gittikten SONRA yapılır. Böylece yalnızca
 * hiç kopyası olmayan ilk istek beklemek zorunda kalır. Önbellek bir deploy
 * ya da cache:clear ile uçsa bile bir sonraki istek yine hızlıdır.
 */
class AnalyticsSnapshot
{
    /** Bayat kopyanın saklanma süresi (gün). */
    private const KOPYA_GUN = 14;

    /** Aynı anda birden fazla tazeleme başlamasın. */
    private const KILIT_DAKIKA = 10;

    /**
     * @param  string    $anahtar      Çağrıyı tanımlayan kısa ad (ör. "most_visited_pages")
     * @param  int       $tazeDakika   Kopyanın taze sayıldığı süre
     * @param  callable  $cek          GA çağrısını yapan kapanış; Collection döndürmeli
     */
    /**
     * GA4 mülk numarası ve servis hesabı anahtarı tanımlı mı? Değilse GA'ya hiç gidilmez.
     */
    public static function configured(): bool
    {
        $credentials = (string) config('analytics.service_account_credentials_json');

        return trim((string) config('analytics.property_id')) !== '' && $credentials !== '' && is_file($credentials);
    }

    /**
     * GA çağrısını güvenli yapar: GA bağlı değilse ya da hata olursa boş koleksiyon döner.
     */
    public static function safe(callable $cek): Collection
    {
        if (! self::configured()) {
            return collect();
        }

        try {
            return collect($cek());
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public static function remember(string $anahtar, int $tazeDakika, callable $cek): Collection
    {
        if (! self::configured()) {
            return collect();
        }

        $veriAnahtari = "ga_snap:{$anahtar}";
        $tazeAnahtari = "ga_snap:{$anahtar}:taze";

        $veri = Cache::get($veriAnahtari);

        // Taze kopya var.
        if ($veri !== null && Cache::get($tazeAnahtari)) {
            return collect($veri);
        }

        // Bayat kopya var: hemen onu ver, tazelemeyi yanıtın ardına bırak.
        if ($veri !== null) {
            self::refreshAfterResponse($anahtar, $tazeDakika, $cek);

            return collect($veri);
        }

        // Hiç kopya yok: bu isteğin beklemesi kaçınılmaz.
        return self::fetchAndStore($anahtar, $tazeDakika, $cek);
    }

    /**
     * Yanıt istemciye bırakıldıktan sonra GA'ya gidip kopyayı yeniler.
     */
    private static function refreshAfterResponse(string $anahtar, int $tazeDakika, callable $cek): void
    {
        $kilitAnahtari = "ga_snap:{$anahtar}:kilit";

        if (Cache::get($kilitAnahtari)) {
            return;
        }

        Cache::put($kilitAnahtari, true, now()->addMinutes(self::KILIT_DAKIKA));

        register_shutdown_function(function () use ($anahtar, $tazeDakika, $cek, $kilitAnahtari) {
            if (function_exists('litespeed_finish_request')) {
                @litespeed_finish_request();
            } elseif (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }

            try {
                @set_time_limit(120);
                self::fetchAndStore($anahtar, $tazeDakika, $cek);
            } catch (\Throwable $e) {
                // Sessiz geç: panel bayat kopyayı göstermeye devam eder.
            } finally {
                Cache::forget($kilitAnahtari);
            }
        });
    }

    /**
     * GA'ya gider, kopyayı yazar ve sonucu döndürür. Hata olursa eldeki
     * bayat kopya korunur; hiç yoksa boş koleksiyon döner.
     */
    private static function fetchAndStore(string $anahtar, int $tazeDakika, callable $cek): Collection
    {
        $veriAnahtari = "ga_snap:{$anahtar}";
        $tazeAnahtari = "ga_snap:{$anahtar}:taze";

        try {
            $sonuc = collect($cek());

            // Collection'ı diziye çevirip saklıyoruz: GA'nın protobuf
            // nesneleri dosya önbelleğinde güvenilir serileşmiyor.
            Cache::put($veriAnahtari, $sonuc->all(), now()->addDays(self::KOPYA_GUN));
            Cache::put($tazeAnahtari, true, now()->addMinutes($tazeDakika));

            return $sonuc;
        } catch (\Throwable $e) {
            return collect(Cache::get($veriAnahtari) ?? []);
        }
    }
}
