<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Models\Path;
use App\Models\Setting;
use App\Models\Language;
use App\Models\Redirect;
use App\Models\SocialMedia;
use App\Support\FooterLayout;
use App\Support\Locales;
use App\Support\Site;
use App\Http\Controllers\Controller;
use App\Http\Middleware\CheckRedirectUrl;
use App\Http\Requests\Setting\StoreSettingRedirectRequest;
use App\Http\Requests\Setting\UpdateSettingGeneralRequest;
use App\Http\Requests\Setting\UpdateSettingPermalinksRequest;
use App\Http\Requests\Setting\UpdateSettingResourcesRequest;
use App\Http\Requests\Setting\UpdateSettingSocialMediasRequest;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    protected string $redirectTo = '/admin/settings';

    public function index()
    {
        $this->authorize('view', Setting::class);

        return view('admin.settings.index', $this->settingsPageData(
            'Ayarlar',
            'Tüm ayar gruplarını buradan yönetin.'
        ));
    }

    public function editGeneral()
    {
        $this->authorize('view', Setting::class);

        $names = array_merge(
            ['site_name', 'site_phone', 'site_email', 'whatsapp', 'telegram', 'site_logo', 'site_logo_light', 'site_indexing', 'sitemap'],
            array_keys(\App\Support\Site::LOCALIZED),
            array_keys($this->localizedRules())
        );
        $values = Setting::query()->whereIn('option_name', $names)->pluck('option_value', 'option_name');

        return view('admin.settings.general', array_merge(
            $this->settingsPageData('Genel ayarlar', 'Site adı, logolar, iletişim bilgileri, WhatsApp ve arama motoru ayarları; her dil için ayrı metinler.'),
            ['values' => $values]
        ));
    }

    private const LOCALIZED_MAX = ['site_name' => 120, 'site_tagline' => 200, 'site_desc' => 400, 'site_address' => 300, 'site_address_short' => 120, 'whatsapp_text' => 300, 'privacy_url' => 255, 'catalog_url' => 255];

    /** Ek diller için ayar alanları ("site_tagline_en" ...), Türkçe alanlarla aynı sınırlarla. */
    protected function localizedRules(): array
    {
        $max = self::LOCALIZED_MAX;
        $rules = [];
        foreach (\App\Support\Locales::all() as $code) {
            if (\App\Support\Locales::isBase($code)) {
                continue;
            }
            foreach (array_keys(\App\Support\Site::LOCALIZED) as $name) {
                $rules[$name.'_'.$code] = 'nullable|string|max:'.($max[$name] ?? 255);
            }
        }

        return $rules;
    }

    /** Footer düzenleyicisinin dili: adresteki ?dil=, yoksa üst bardaki içerik dili. */
    private function footerLanguage(Request $request): string
    {
        $code = $request->input('dil');

        return is_string($code) && Locales::exists($code) ? $code : Locales::admin();
    }

    public function editFooter(Request $request)
    {
        $this->authorize('view', Setting::class);

        $language = $this->footerLanguage($request);
        $saved = FooterLayout::saved($language);
        // "… düzenini kopyala": başka dilin düzeni uyarlanıp editöre yüklenir, Kaydet'e basılana kadar sitede değişmez.
        $from = $request->query('kopya');
        $from = is_string($from) && Locales::exists($from) && $from !== $language ? $from : null;

        $records = fn (string $type, $items) => $items->map(fn ($item) => [
            'type' => $type, 'item_id' => $item->id, 'name' => $type === 'product' ? $item->name() : $item->menuTitle(),
            'url' => $item->url(), 'draft' => $item->status !== 'active',
        ])->values();

        $names = FooterLayout::menuNames($language);

        return view('admin.settings.footer', $this->settingsPageData('Footer', '') + [
            'language' => $language,
            'isSaved' => $saved !== null,
            'copiedFrom' => $from,
            'editor' => [
                'layout' => $from ? FooterLayout::translated($from, $language) : ($saved ?? FooterLayout::default($language)),
                'dirty' => $from !== null,
                'widgets' => FooterLayout::WIDGETS,
                'colors' => FooterLayout::COLORS,
                'productLists' => FooterLayout::PRODUCT_LISTS,
                'contactItems' => FooterLayout::CONTACT_ITEMS,
                'maxColumns' => FooterLayout::MAX_COLUMNS,
                'logo' => Site::logoLight(),
                'categories' => $records('product_category', \App\Models\ProductCategory::query()->lang($language)->orderBy('order')->orderBy('id')->get()),
                'products' => $records('product', \App\Models\Product::query()->lang($language)->with('category')->orderBy('order')->orderBy('id')->get()),
                'links' => collect(\App\Support\AdminLinkOptions::all($language))
                    ->reject(fn ($link) => in_array($link['group'], ['Ürün', 'Ürün kategorisi'], true)) // bunlar kayda bağlı eklenir
                    ->map(fn ($link) => ['label' => $names[$link['url']] ?? $link['label']] + $link)->values(),
                'preview' => route('settings.footer.preview', ['dil' => $language]),
            ],
        ]);
    }

    /** Kaydedilmemiş düzenin önizlemesi (editördeki çerçevede gösterilir). */
    public function previewFooter(Request $request)
    {
        $this->authorize('view', Setting::class);

        $panel = app()->getLocale();
        app()->setLocale($this->footerLanguage($request));
        try {
            return response(view('admin.settings.footer-preview', [
                'footer' => FooterLayout::render(FooterLayout::normalize((array) $request->input('layout', []))),
            ])->render());
        } finally {
            app()->setLocale($panel);
        }
    }

    public function updateFooter(Request $request)
    {
        $this->authorize('update', Setting::class);

        $language = $this->footerLanguage($request);
        $layout = json_decode((string) $request->input('layout'), true);
        if (! is_array($layout) || ! isset($layout['columns'])) {
            return back()->with('error', 'Footer okunamadı, lütfen tekrar deneyin.');
        }
        FooterLayout::save($language, $layout);

        return redirect()->route('settings.footer.edit', ['dil' => $language])->with('success', Locales::adminName($language).' footer kaydedildi.');
    }

    public function resetFooter(Request $request)
    {
        $this->authorize('update', Setting::class);

        $language = $this->footerLanguage($request);
        FooterLayout::reset($language);

        return redirect()->route('settings.footer.edit', ['dil' => $language])->with('success', Locales::adminName($language).' footer varsayılana döndü.');
    }

    public function editSeo()
    {
        $this->authorize('view', Setting::class);

        return view('admin.settings.seo', array_merge(
            $this->settingsPageData('SEO Ayarları', 'Kendi meta bilgisi olmayan sayfalarda kullanılan varsayılan meta etiketleri.'),
            [
                'defaultMetaTitle' => Setting::where('option_name', 'site_default_meta_title')->first(),
                'defaultMetaDescription' => Setting::where('option_name', 'site_default_meta_description')->first(),
                'defaultMetaKeywords' => Setting::where('option_name', 'site_default_meta_keywords')->first(),
                'defaultMetaImage' => Setting::where('option_name', 'site_default_meta_image')->first(),
            ]
        ));
    }

    public function editSocialMedias()
    {
        $this->authorize('view', Setting::class);

        return view('admin.settings.social-medias', array_merge(
            $this->settingsPageData('Sosyal Medya', 'Alt banttaki sosyal medya ikonlarının bağlantıları. Facebook, Twitter, LinkedIn ve Instagram tasarım gereği hep görünür (adres boşsa tıklanmaz); YouTube, TikTok ve Pinterest yalnızca adres girilince eklenir.'),
            [
                'socialMedias' => SocialMedia::all(),
            ]
        ));
    }

    public function editPermalinks()
    {
        $this->authorize('view', Setting::class);
        $languageCode = \App\Support\Locales::admin();
        $languageNote = count(\App\Support\Locales::all()) > 1
            ? ' Şu an '.\App\Support\Locales::adminName($languageCode).' sitenin adresleri düzenleniyor (üst bardaki içerik dili seçicisinden değiştirilir).'
            : '';

        return view('admin.settings.permalinks', array_merge(
            $this->settingsPageData('Adres Yapısı', 'Blog, ürün ve ürün kategorisi adreslerinin ilk bölümü.'.$languageNote),
            [
                'groups' => collect(self::PERMALINK_GROUPS)->map(fn ($group, $key) => $group + [
                    'key' => $key,
                    'label' => Path::lookup($group['types'][0], $languageCode)?->label ?? '',
                ])->values(),
            ]
        ));
    }

    public function editResources()
    {
        $this->authorize('view', Setting::class);

        return view('admin.settings.resources', array_merge(
            $this->settingsPageData('Entegrasyonlar', 'Google etiketi ve siteye eklenecek özel kodlar.'),
            [
                'siteGtag' => Setting::where('option_name', 'site_gtag')->first(),
                'importJs' => Setting::where('option_name', 'import_javascript')->first(),
                'import_css' => Setting::where('option_name', 'import_css')->first(),
            ]
        ));
    }

    public function redirects()
    {
        $this->authorize('view', Setting::class);

        $redirects = Redirect::orderBy('created_at', 'desc')->get();

        return view('admin.settings.redirects', array_merge(
            $this->settingsPageData('Yönlendirmeler', 'Eski adresleri yenilerine 301 ile yönlendirin.'),
            ['redirects' => $redirects]
        ));
    }

    public function updateGeneral(Request $request)
    {
        $this->authorize('update', Setting::class);

        $base = [];
        foreach (array_diff_key(self::LOCALIZED_MAX, ['site_name' => true]) as $name => $max) {
            $base[$name] = 'nullable|string|max:'.$max;
        }
        $data = $request->validate([
            'site_name' => 'required|string|max:120',
            'site_phone' => 'nullable|string|max:40',
            'site_email' => 'nullable|email|max:120',
            'whatsapp' => 'nullable|regex:/^[0-9]{8,15}$/',
            'telegram' => ['nullable', 'regex:/^(\+?[0-9][0-9 ()-]{7,24}|@?[A-Za-z][A-Za-z0-9_]{4,31})$/'],
            'site_logo' => 'nullable|integer',
            'site_logo_light' => 'nullable|integer',
        ] + $base + $this->localizedRules(), ['whatsapp.regex' => 'WhatsApp numarası ülke koduyla, yalnızca rakam olmalı (902123202069).', 'telegram.regex' => 'Telegram için ülke kodlu telefon numarası (+905313745065) ya da kullanıcı adı yazın.'], [
            'site_name' => 'Site adı', 'site_phone' => 'Telefon', 'site_email' => 'E-posta',
        ]);
        // Kutucuk "indekslemeyi devre dışı bırak" anlamında
        $data['site_indexing'] = $request->boolean('indexing') ? 'false' : 'true';
        $data['sitemap'] = $request->boolean('sitemap') ? 'true' : 'false';

        foreach ($data as $name => $value) {
            Setting::query()->updateOrCreate(['option_name' => $name], ['option_value' => (string) ($value ?? '')]);
        }

        return redirect()->route('settings.general.edit')->with('success', 'Genel ayarlar kaydedildi.');
    }

    public function updateSeo(UpdateSettingGeneralRequest $request)
    {
        $this->authorize('update', Setting::class);

        $defaultMetaTitle = Setting::firstOrNew(['option_name' => 'site_default_meta_title']);
        $defaultMetaTitle->option_value = $request->input('default_meta_title');
        $defaultMetaTitle->save();

        $defaultMetaDescription = Setting::firstOrNew(['option_name' => 'site_default_meta_description']);
        $defaultMetaDescription->option_value = $request->input('default_meta_description');
        $defaultMetaDescription->save();

        $defaultMetaKeywords = Setting::firstOrNew(['option_name' => 'site_default_meta_keywords']);
        $defaultMetaKeywords->option_value = $request->input('default_meta_keywords');
        $defaultMetaKeywords->save();

        $defaultMetaImage = Setting::firstOrNew(['option_name' => 'site_default_meta_image']);
        $defaultMetaImage->option_value = $request->input('default_meta_image');
        $defaultMetaImage->save();

        return redirect()->route('settings.seo.edit')->with('success', __('admin.GeneralsUpdated'));
    }

    public function updateSocialMedias(UpdateSettingSocialMediasRequest $request)
    {
        $this->authorize('update', Setting::class);

        $socialMedias = SocialMedia::all();

        foreach ($socialMedias as $socialMedia) {
            $media = SocialMedia::where('option_name', $socialMedia->option_name)->firstOrFail();
            $media->option_value = $request->input($socialMedia->option_name);
            $media->save();
        }

        return redirect()->route('settings.socialmedias.edit')->with('success', __('admin.SocialMediasUpdated'));
    }

    /**
     * Bir modülün liste sayfası, içerikleri ve kategorileri aynı ön eki paylaşmak zorunda
     * (yönlendirici farklı ön ekte 404 verir); bu yüzden üçü birlikte güncellenir.
     */
    private const PERMALINK_GROUPS = [
        'post' => ['title' => 'Blog', 'types' => ['post_list', 'post', 'post_category'], 'example' => '/{önek}/yazi-adresi'],
        'product' => ['title' => 'Ürün sayfaları', 'types' => ['product'], 'example' => '/{önek}/urun-adresi ({category} kategori adresiyle değişir)'],
        'product_category' => ['title' => 'Ürün kategorileri', 'types' => ['product_category'], 'example' => '/{önek}/kategori-adresi (boş bırakılabilir)'],
    ];

    public function updatePermalinks(UpdateSettingPermalinksRequest $request)
    {
        $this->authorize('update', Setting::class);

        $languageCode = \App\Support\Locales::admin();
        $labels = [];
        foreach (self::PERMALINK_GROUPS as $key => $group) {
            // "Blog Yazıları" → "blog-yazilari" (Türkçe harfler ASCII'ye çevrilir). Ürün önekinde "/" ve "{category}" korunur.
            $raw = strtr((string) $request->input($key), ['ı' => 'i', 'İ' => 'i']);
            $labels[$key] = $key === 'post'
                ? \Illuminate\Support\Str::slug($raw)
                : implode('/', array_filter(array_map(fn ($part) => $part === '{category}' ? $part : \Illuminate\Support\Str::slug($part), explode('/', trim($raw, '/'))), fn ($part) => $part !== ''));
        }

        $errors = [];
        if ($labels['post'] === '') {
            $errors['post'] = 'Bu alan boş bırakılamaz.';
        } elseif (\App\Models\Pageslug::query()->where('url', $labels['post'])->where('lang', $languageCode)
            ->whereNotIn('id', Page::query()->where('language_code', $languageCode)->where('type', 'post_list')->pluck('pageslug_id'))
            ->exists()) {
            $errors['post'] = 'Bu adres başka bir sayfa tarafından kullanılıyor.';
        }
        if ($labels['product'] === '' || $labels['product'] === '{category}') {
            $errors['product'] = 'Ürün adresleri için bir önek girin (ör. "product" ya da "urunler/{category}").';
        }
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        // Blog: yol kayıtları + liste sayfasının adresi birlikte değişir; eski önek 301 ile yenisine yönlenir.
        \App\Support\PermalinkPrefix::change($languageCode, self::PERMALINK_GROUPS['post']['types'], $labels['post']);
        // Ürün ve kategori: yalnızca yol kaydı (eski adresler için Yönlendirmeler'e kayıt ekleyin).
        foreach (['product', 'product_category'] as $key) {
            Path::query()->updateOrCreate(['type' => $key, 'language_code' => $languageCode], ['label' => $labels[$key]]);
        }
        Path::flushMemo();
        \App\Support\PageCache::flush();

        return redirect()->route('settings.permalinks.edit')->with('success', __('admin.PermalinksUpdated'));
    }

    public function updateResources(UpdateSettingResourcesRequest $request)
    {
        $this->authorize('update', Setting::class);

        foreach (['site_gtag' => 'gtag', 'import_javascript' => 'import_js', 'import_css' => 'import_css'] as $name => $field) {
            Setting::query()->updateOrCreate(['option_name' => $name], ['option_value' => $request->input($field)]);
        }

        return redirect()->route('settings.resources.edit')->with('success', __('admin.ResourcesUpdated'));
    }

    public function createRedirect(StoreSettingRedirectRequest $request)
    {
        $this->authorize('update', Setting::class);

        $clean = fn (string $url) => trim(str_starts_with(trim($url), url('').'/') ? substr(trim($url), strlen(url(''))) : trim($url));
        $path = CheckRedirectUrl::normalize($request->input('url'));
        if (str_ends_with($request->input('url'), '/*') && ! str_ends_with($path, '/*')) {
            $path .= '/*';
        }
        $target = $clean($request->input('redirect_url'));
        if (! preg_match('#^(https?://|/)#i', $target)) {
            $target = '/'.$target;
        }

        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            return redirect()->route('redirects')->with('error', __('admin.AdminRedirectWarning'));
        }
        $sameSite = ! preg_match('#^https?://#i', $target);
        if ($path === '/' || ($sameSite && CheckRedirectUrl::normalize($target) === $path)) {
            return back()->withInput()->with('error', $path === '/' ? 'Ana sayfa yönlendirilemez.' : 'Bir adres kendisine yönlendirilemez.');
        }

        // Aynı eski adres ikinci kez girilirse kayıt güncellenir (iki kayıttan hangisinin geçerli olduğu belirsiz kalırdı).
        Redirect::query()->updateOrCreate(['url' => $path], ['redirect_url' => $target]);

        return redirect()->route('redirects')->with('success', __('admin.RedirectCreated'));
    }

    public function destroyRedirect($id)
    {
        $this->authorize('update', Setting::class);

        Redirect::query()->findOrFail($id)->delete();

        return redirect(route('redirects'))->with('success', __('admin.RedirectDeleted'));
    }

    private function settingsPageData(string $pageTitle, string $pageDescription): array
    {
        $pages = [
            ['route' => 'settings.general.edit', 'title' => 'Genel', 'description' => 'Site adı, iletişim, logo, indeksleme.'],
            ['route' => 'settings.footer.edit', 'title' => 'Footer', 'description' => 'Sütunlar, menüler, logo, yazılar ve renkler; her dil için.'],
            ['route' => 'settings.seo.edit', 'title' => 'SEO', 'description' => 'Varsayilan meta etiketleri.'],
            ['route' => 'languages.index', 'title' => 'Diller', 'description' => 'Site dilleri ve adres önekleri.'],
            ['route' => 'translations.index', 'title' => 'Dil Metinleri', 'description' => 'Sitenin sabit arayüz metinlerinin çevirileri.'],
            ['route' => 'settings.socialmedias.edit', 'title' => 'Sosyal Medya', 'description' => 'Sosyal medya profil linkleri.'],
            ['route' => 'settings.permalinks.edit', 'title' => 'Adres yapısı', 'description' => 'Adreslerin ilk bölümü (blog, ürünler).'],
            ['route' => 'settings.resources.edit', 'title' => 'Entegrasyonlar', 'description' => 'Google Analytics ve özel kodlar.'],
            ['route' => 'redirects', 'title' => 'Yönlendirmeler', 'description' => '301 yönlendirmeleri.'],
        ];

        return [
            'settingsPages' => $pages,
            'settingsPageTitle' => $pageTitle,
            'settingsPageDescription' => $pageDescription,
        ];
    }
}
