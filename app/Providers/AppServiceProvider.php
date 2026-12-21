<?php

namespace App\Providers;

use App\Models\Language;
use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Support\AnalyticsSnapshot;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\Period;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Arayüz metinleri: lang/{dil}.json + panelden düzenlenen `translations` kayıtları (bkz. DatabaseTranslationLoader).
        // TranslationServiceProvider ertelenmiş (deferred) olduğundan bağlama sonradan ezilir; extend her durumda uygulanır.
        $this->app->extend('translation.loader', fn ($loader, $app) => new \App\Support\DatabaseTranslationLoader(
            $app['files'],
            [base_path('vendor/laravel/framework/src/Illuminate/Translation/lang'), $app['path.lang']]
        ));
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        app()->useLangPath(base_path('lang'));

        // Ziyaretçi sayfa önbelleği: içerik / ayar kaydı değişince saklı sayfalar geçersiz olur (sessiz kayıtlar olay üretmez: komutlar SiteNavigation::flush() çağırır).
        \Illuminate\Support\Facades\Event::listen(['eloquent.saved: *', 'eloquent.deleted: *', 'eloquent.restored: *'], function (string $event) {
            $model = trim(substr($event, strpos($event, ': ') + 2));
            if (in_array($model, \App\Support\PageCache::CONTENT_MODELS, true)) {
                \App\Support\PageCache::flush();
            }
        });
        Schema::defaultStringLength(191);
        Paginator::useBootstrap();

        // Ön yüz (site.*) verileri App\Support\Site ve App\Support\SiteNavigation üzerinden gelir.

        View::composer('admin.*', function ($view) {

            // Bu veriler istek boyunca sabittir: modules (16 satır) 20 ayrı
            // sorguyla, settings 3 sorguyla, languages 1 sorguyla çekiliyordu ve
            // composer HER view render'ında çalıştığı için ürün listesinde 184
            // sorgunun 120'si tek başına modules'tü. Analytics çağrıları da her
            // seferinde tekrar deneniyordu. Tek sefer hesaplayıp saklıyoruz.
            static $paylasilan = null;

            if ($paylasilan === null) {
                // 20 ayrı first() yerine tek sorgu, tipe göre indeksle
                $modules = Module::all();
                $tip = fn (string $t) => $modules->firstWhere('type', $t);

                $ayar = fn (string $ad) => Setting::where('option_name', $ad)->first();

                // DİKKAT: Analytics çağrılarını buraya GERİ KOYMA. MapData ve
                // UserTypes yalnızca admin.home (ve içindeki harita partial'ı)
                // tarafından kullanılıyor, ama bu composer HER admin sayfasında
                // çalışıyor. Önbellek soğukken ikisi birlikte ~1.9 sn tutuyordu
                // ve bunu ürün listesinden menülere kadar her sayfa ödüyordu.
                // Artık aşağıdaki dashboard'a özel composer çekiyor.
                $paylasilan = [
                    'languages' => Language::all(),
                    'siteIndexing' => $ayar('site_indexing'),
                    'liveStatus' => $ayar('live'),
                    'domain' => $ayar('domain'),
                    'modules' => $modules,
                    'pageModule' => $tip('page'),
                    'productModule' => $tip('product'),
                    'postModule' => $tip('post'),
                    'workModule' => $tip('work'),
                    'mediaModule' => $tip('media'),
                    'menuModule' => $tip('menu'),
                    'contactModule' => $tip('contact'),
                    'subscribeModule' => $tip('subscribe'),
                    'fileLibraryModule' => $tip('file_library'),
                    'languageConnectionModule' => $tip('language_connection'),
                    'userModule' => $tip('user'),
                    'settingModule' => $tip('setting'),
                    'analysisModule' => $tip('analysis'),
                    'trashRecoveryModule' => $tip('trash_recovery'),
                    'cloneModule' => $tip('clone'),
                ];
            }

            foreach ($paylasilan as $anahtar => $deger) {
                $view->with($anahtar, $deger);
            }
        });

        // Harita ve yeni/dönen ziyaretçi oranı sadece panel ana sayfasında görünüyor.
        // Bayat kopya anında dönüyor, tazeleme yanıttan sonra yapılıyor; GA bağlı değilse boş gelir.
        View::composer(['admin.home', 'admin.partials.dashboard-am5-map'], function ($view) {
            $view->with('MapData', AnalyticsSnapshot::remember(
                'top_countries_30',
                60 * 6,
                fn () => Analytics::fetchTopCountries(Period::days(30), 100)
            ));

            $userTypes = AnalyticsSnapshot::remember(
                'user_types_30',
                60 * 6,
                fn () => Analytics::fetchUserTypes(Period::days(30))
            );

            // Veri yoksa (GA bağlı değil ya da henüz ziyaret yok) kart bilgi mesajı gösterir.
            $view->with('UserTypes', $userTypes->count() >= 2 && (int) ($userTypes[0]['activeUsers'] ?? 0) > 0 ? $userTypes : null);
        });

        view::composer('layouts.layoutMaster', function ($view) {
            $view->with('notifications', User::find(auth()->user()->id)->notifications()->orderBy('created_at', 'desc')->take(3)->get());

            $view->with('new_notifications', User::find(auth()->user()->id)->notifications()->where('read_at', null)->count());

        });
    }
}
