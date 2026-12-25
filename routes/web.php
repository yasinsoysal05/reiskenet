<?php

use App\Http\Controllers\Admin\AdminBlockController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminContentLanguageController;
use App\Http\Controllers\Admin\AdminGeneralController;
use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\AdminLanguageController;
use App\Http\Controllers\Admin\AdminProductCategoryController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminTranslationController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminPostPickerController;
use App\Http\Controllers\Admin\AdminMediaPickerController;
use App\Http\Controllers\Admin\AdminMenuController;
use App\Http\Controllers\Admin\AdminNotificationsController;
use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AdminPostController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminSubscribeController;
use App\Http\Controllers\Admin\AdminTrashRecoveryController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\App\FormController;
use App\Http\Controllers\App\SiteController;
use App\Http\Controllers\App\SitemapController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Yönetim paneli
|--------------------------------------------------------------------------
*/
Route::get('admin/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('admin/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
Route::post('admin/logout', [LoginController::class, 'logout'])->name('logout');

Route::prefix('admin')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', [AdminHomeController::class, 'index'])->name('admin');

        // İçerik dili (üst bardaki seçici) ve dil sürümleri ("İngilizce sürümünü oluştur")
        Route::post('content-language/{code}', [AdminContentLanguageController::class, 'switch'])->where('code', '[a-z]{2,5}')->name('admin.content-language');
        Route::post('language-versions/{type}/{id}/{lang}', [AdminContentLanguageController::class, 'store'])
            ->where(['type' => 'page|category|post|product|product_category', 'id' => '\d+', 'lang' => '[a-z]{2,5}'])
            ->name('admin.language-versions.store');

        // Sayfalar (ağaç listesindeki hızlı işlemler; resource rotasından önce tanımlanmalı)
        Route::post('pages/reorder', [AdminPageController::class, 'reorder'])->name('pages.reorder');
        Route::post('pages/bulk', [AdminPageController::class, 'bulk'])->name('pages.bulk');
        Route::patch('pages/{page}/status', [AdminPageController::class, 'setStatus'])->name('pages.status');
        Route::post('pages/{page}/duplicate', [AdminPageController::class, 'duplicate'])->name('pages.duplicate');
        Route::resource('pages', AdminPageController::class)->except(['show']);

        // Blok editörü
        Route::post('blocks/upload', [AdminBlockController::class, 'upload'])->name('admin.blocks.upload');
        Route::post('blocks/live-preview', [AdminBlockController::class, 'preview'])->name('blocks.livePreview');

        // Blok editörü medya seçicisi (kütüphane listesi, alt metin güncelleme, adresten medya bilgisi)
        Route::get('blocks/media', [AdminMediaPickerController::class, 'index'])->name('admin.blocks.media');
        Route::post('blocks/media/lookup', [AdminMediaPickerController::class, 'lookup'])->name('admin.blocks.media.lookup');
        Route::patch('blocks/media/{media}', [AdminMediaPickerController::class, 'update'])->name('admin.blocks.media.update');

        // Blok editörü blog yazısı seçicisi (aranabilir liste + seçili kimliklerin özeti)
        Route::get('blocks/posts', [AdminPostPickerController::class, 'index'])->name('admin.blocks.posts');
        Route::post('blocks/posts/lookup', [AdminPostPickerController::class, 'lookup'])->name('admin.blocks.posts.lookup');

        // Sürümler (sayfa, ürün, kategori, blog yazısı)
        foreach ([
            'pages' => ['page', AdminPageController::class],
            'categories' => ['category', AdminCategoryController::class],
            'posts' => ['post', AdminPostController::class],
        ] as $resource => [$param, $controller]) {
            Route::post("versions/{$resource}/{{$param}}", [$controller, 'createVersion'])->name("admin.{$resource}.versions.create");
            Route::get("versions/{$resource}/{{$param}}", [$controller, 'getVersions'])->name("admin.{$resource}.versions.index");
            Route::post("versions/{$resource}/{{$param}}/restore", [$controller, 'restoreVersion'])->name("admin.{$resource}.versions.restore");
            Route::delete("versions/{$resource}/{{$param}}", [$controller, 'deleteVersion'])->name("admin.{$resource}.versions.delete");
            Route::post("versions/{$resource}/{{$param}}/compare", [$controller, 'compareVersions'])->name("admin.{$resource}.versions.compare");
        }

        // Haber kategorileri
        Route::post('categories/store-ajax', [AdminCategoryController::class, 'storeAjax'])->name('categories.ajax.create');
        Route::resource('categories', AdminCategoryController::class)->except(['show']);

        // Blog yazıları
        Route::resource('posts', AdminPostController::class)->except(['show']);

        // Ürünler ve ürün kategorileri
        Route::post('products/{product}/duplicate', [AdminProductController::class, 'duplicate'])->name('products.duplicate');
        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::resource('product-categories', AdminProductCategoryController::class)->except(['show'])->parameters(['product-categories' => 'product_category']);

        // Diller ve dil metinleri (arayüz çevirileri)
        Route::resource('languages', AdminLanguageController::class)->except(['show']);
        Route::get('translations', [AdminTranslationController::class, 'index'])->name('translations.index');
        Route::put('translations', [AdminTranslationController::class, 'update'])->name('translations.update');
        Route::post('translations/scan', [AdminTranslationController::class, 'scan'])->name('translations.scan');

        // Kullanıcılar
        Route::get('profile', [AdminUserController::class, 'profile'])->name('profile');
        Route::put('users/password/{user}', [AdminUserController::class, 'updatePassword'])->name('users.password.update');
        Route::resource('users', AdminUserController::class)->except(['show']);

        // Medya
        Route::post('editor/upload', [AdminMediaController::class, 'storeAjaxEditor']);
        Route::get('medias/get-media-info/{id}', [AdminMediaController::class, 'getMediaInfo']);
        Route::post('medias/modal/delete', [AdminMediaController::class, 'deleteAjax']);
        Route::put('medias/modal/edit/{id}', [AdminMediaController::class, 'updateAjax']);
        Route::post('medias/create-ajax', [AdminMediaController::class, 'storeAjax']);
        Route::get('media/download/{media}', [AdminMediaController::class, 'download'])->name('medias.download');
        Route::get('media/list', [AdminMediaController::class, 'listAjax'])->name('admin.media.list');
        Route::post('media/delete-multiple', [AdminMediaController::class, 'deleteMultiple'])->name('admin.media.deleteMultiple');
        Route::delete('media/delete/{id}', [AdminMediaController::class, 'deleteAjaxById'])->name('admin.media.delete');
        Route::resource('medias', AdminMediaController::class)->only(['index', 'store', 'update', 'destroy']);

        // Liste ekranlarındaki sıralama, toplu silme ve toplu durum
        Route::post('order', [AdminGeneralController::class, 'order'])->name('order');
        Route::post('multi-delete', [AdminGeneralController::class, 'multiDelete'])->name('multiDelete');
        Route::post('multi-status', [AdminGeneralController::class, 'multiStatus'])->name('multiStatus');

        // Ayarlar
        Route::get('settings', [AdminSettingController::class, 'index'])->name('settings');
        Route::get('settings/general', [AdminSettingController::class, 'editGeneral'])->name('settings.general.edit');
        Route::put('settings/general', [AdminSettingController::class, 'updateGeneral'])->name('settings.general.update');
        Route::get('settings/footer', [AdminSettingController::class, 'editFooter'])->name('settings.footer.edit');
        Route::put('settings/footer', [AdminSettingController::class, 'updateFooter'])->name('settings.footer.update');
        Route::delete('settings/footer', [AdminSettingController::class, 'resetFooter'])->name('settings.footer.reset');
        Route::post('settings/footer/preview', [AdminSettingController::class, 'previewFooter'])->name('settings.footer.preview');
        Route::get('settings/seo', [AdminSettingController::class, 'editSeo'])->name('settings.seo.edit');
        Route::put('settings/seo', [AdminSettingController::class, 'updateSeo'])->name('settings.seo.update');
        Route::get('settings/social-medias', [AdminSettingController::class, 'editSocialMedias'])->name('settings.socialmedias.edit');
        Route::put('settings/social-medias', [AdminSettingController::class, 'updateSocialMedias'])->name('settings.socialmedias.update');
        Route::get('settings/permalinks', [AdminSettingController::class, 'editPermalinks'])->name('settings.permalinks.edit');
        Route::put('settings/permalinks', [AdminSettingController::class, 'updatePermalinks'])->name('settings.permalinks.update');
        Route::get('settings/resources', [AdminSettingController::class, 'editResources'])->name('settings.resources.edit');
        Route::put('settings/resources', [AdminSettingController::class, 'updateResources'])->name('settings.resources.update');
        Route::get('settings/redirects', [AdminSettingController::class, 'redirects'])->name('redirects');
        Route::post('settings/create-redirect', [AdminSettingController::class, 'createRedirect'])->name('settings.redirect.store');
        Route::delete('settings/{id}/delete-redirect', [AdminSettingController::class, 'destroyRedirect'])->name('settings.redirect.destroy');

        // Çöp kutusu
        Route::get('trashs', [AdminTrashRecoveryController::class, 'index'])->name('trashs.index');
        Route::post('trashs/recover/{type}/{id}', [AdminTrashRecoveryController::class, 'recover'])->name('trashs.recoverItem');
        Route::post('trashs/delete/{type}/{id}', [AdminTrashRecoveryController::class, 'delete'])->name('trashs.deleteItem');

        // Menüler (üst menü, alt bant, yasal bağlantılar)
        Route::post('menus/link-status', [AdminMenuController::class, 'linkStatus'])->name('menus.linkStatus');
        Route::resource('menus', AdminMenuController::class)->only(['index', 'store']);

        // Formlar ve bülten
        Route::get('contacts/export/csv', [AdminContactController::class, 'exportCsv'])->name('contacts.export.csv');
        Route::get('contacts/{contact}/file/{field}', [AdminContactController::class, 'file'])->where('field', 'ek[12]')->name('contacts.file');
        Route::resource('contacts', AdminContactController::class)->only(['index', 'show', 'destroy']);
        Route::get('subscribers/export/csv', [AdminSubscribeController::class, 'exportCsv'])->name('subscribers.export.csv');
        Route::resource('subscribers', AdminSubscribeController::class)->only(['index', 'destroy']);

        // Panel analitiği (Google Analytics)
        Route::get('visitors-and-page-views', [AdminHomeController::class, 'VisitorsAndPageViews'])->name('VisitorsAndPageViews');
        Route::get('total-visitors-and-page-views', [AdminHomeController::class, 'TotalVisitorsAndPageViews'])->name('TotalVisitorsAndPageViews');
        Route::get('top-referrers', [AdminHomeController::class, 'TopReferrers'])->name('TopReferrers');
        Route::get('most-visited-pages', [AdminHomeController::class, 'MostVisitedPages'])->name('MostVisitedPages');
        Route::get('get-page-status', [AdminHomeController::class, 'GetPageStatus'])->name('GetPageStatus');
        Route::get('get-all-page', [AdminHomeController::class, 'GetAllPage'])->name('GetAllPage');

        // Bildirimler
        Route::get('notifications', [AdminNotificationsController::class, 'index'])->name('notifications');
        Route::get('notification/handle/{id}', [AdminNotificationsController::class, 'handle'])->name('handleNotification');
        Route::post('notification/dismiss', [AdminNotificationsController::class, 'markAllAsRead'])->name('markAllAsRead');
    });

// CKEditor içindeki görsel tarayıcısı
Route::group(['prefix' => 'laravel-filemanager', 'middleware' => ['web', 'auth']], function () {
    \UniSharp\LaravelFilemanager\Lfm::routes();
});

/*
|--------------------------------------------------------------------------
| Ön yüz
|--------------------------------------------------------------------------
*/
Route::get('/robots.txt', \App\Http\Controllers\App\RobotsController::class)->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'indexManifest'])->name('sitemap.index');
Route::get('/sitemap-{lang}.xml', [SitemapController::class, 'index'])
    ->where('lang', '[a-z]{2,5}')
    ->name('sitemap.lang');

// Ön yüz formları (bilgi formu, servis talebi): JSON yanıt
Route::post('form/{kind}', [FormController::class, 'submit'])->where('kind', 'contact|service')->middleware('throttle:20,1')->name('site.form');

Route::get('/storage/v/{width}/{path}', [App\Http\Controllers\App\ImageVariantController::class, 'show'])
    ->whereNumber('width')
    ->where('path', '.+');

Route::get('/storage/{path}', [App\Http\Controllers\App\StorageFallbackController::class, 'show'])
    ->where('path', '.*');

// İçerik adresleri (en sonda kalmalı): dil öneki, sayfa, ürün, kategori ve blog yazısı SiteController'da çözülür.
Route::get('/', [SiteController::class, 'show'])->middleware('page.cache')->name('site.home');
Route::get('/{path}', [SiteController::class, 'show'])->where('path', '.*')->middleware('page.cache')->name('site.page');
