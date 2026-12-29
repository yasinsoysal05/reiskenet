{{--
  Ön yüz iskeleti (Reiskenet v3 tasarımı). Değişkenler:
  $meta: title, description, canonical, og_image, og_type, preload, schema · $alternates: Locales::alternates()
  $home (ana sayfa mı) · $scripts: ek betikler (blog, galeri) · $bodyClass · içerik: @yield('content') · @yield('after_main')
--}}
@php
    use App\Support\Locales;
    use App\Support\Site;
    use App\Support\SiteNavigation;

    $lang = Locales::current();
    $home = $home ?? false;
    $contact = Site::contact();
    $categories = SiteNavigation::products();
    $mega = SiteNavigation::megaMenu();
    $productsUrl = SiteNavigation::productsUrl();
    $primary = SiteNavigation::menu('primary');
    $alternates = $alternates ?? Locales::alternates();
    $base = rtrim(config('app.url'), '/');
    $abs = fn ($url) => $url === '' ? '' : (preg_match('#^https?://#', $url) ? $url : $base.'/'.ltrim($url, '/'));
    $noindex = ! empty($meta['noindex']) || ! \App\Helpers\SeoHelper::isIndexingEnabled();
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0A0B0D">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $meta['title'] ?? Site::name() }}</title>
@if (! empty($meta['description']))<meta name="description" content="{{ $meta['description'] }}">@endif
@if (($meta['canonical'] ?? null) !== '')<link rel="canonical" href="{{ $abs($meta['canonical'] ?? request()->getPathInfo()) }}">@endif
@foreach ($alternates as $code => $alt)
@if ($alt['exact'])<link rel="alternate" hreflang="{{ $code }}" href="{{ $abs($alt['url']) }}">@endif
@endforeach
@if (($alternates[Locales::base()]['exact'] ?? false))<link rel="alternate" hreflang="x-default" href="{{ $abs($alternates[Locales::base()]['url']) }}">@endif
@if (! empty($meta['keywords']))<meta name="keywords" content="{{ $meta['keywords'] }}">@endif
<link rel="icon" type="image/png" sizes="64x64" href="/site/logo/favicon-64.png">
<link rel="apple-touch-icon" href="/site/logo/favicon-180.png">
<meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
<meta property="og:site_name" content="{{ Site::name() }}">
<meta property="og:locale" content="{{ Locales::og() }}">
<meta property="og:title" content="{{ $meta['title'] ?? Site::name() }}">
@if (! empty($meta['description']))<meta property="og:description" content="{{ $meta['description'] }}">@endif
<meta property="og:url" content="{{ $abs($meta['canonical'] ?? request()->getPathInfo()) }}">
@if (! empty($meta['og_image']))<meta property="og:image" content="{{ $abs($meta['og_image']) }}">@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $meta['title'] ?? Site::name() }}">
@if (! empty($meta['description']))<meta name="twitter:description" content="{{ $meta['description'] }}">@endif
@if (! empty($meta['og_image']))<meta name="twitter:image" content="{{ $abs($meta['og_image']) }}">@endif
@if ($noindex)<meta name="robots" content="noindex, nofollow">@endif
@if (! empty($meta['preload']))<link rel="preload" as="image" href="{{ $meta['preload'] }}" fetchpriority="high">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap&subset=latin-ext" rel="stylesheet">
<link rel="stylesheet" href="/site/css/site.css?v={{ @filemtime(public_path('site/css/site.css')) }}">
@unless ($home)<link rel="stylesheet" href="/site/css/inner.css?v={{ @filemtime(public_path('site/css/inner.css')) }}">@endunless
<link rel="stylesheet" href="/site/css/menu.css?v={{ @filemtime(public_path('site/css/menu.css')) }}">
<link rel="stylesheet" href="/site/css/footer.css?v={{ @filemtime(public_path('site/css/footer.css')) }}">
<link rel="stylesheet" href="/site/css/fixes.css?v={{ @filemtime(public_path('site/css/fixes.css')) }}">
<script>document.documentElement.classList.add('js')</script>
@if (! empty($meta['schema']))
<script type="application/ld+json">
{!! $meta['schema'] !!}
</script>
@endif
{!! Site::customCode('import_css', 'style') !!}
{!! Site::googleTag() !!}
</head>
<body @if (! empty($bodyClass)) class="{{ $bodyClass }}" @endif>
<a class="skip" href="#icerik">{{ __('İçeriğe geç') }}</a>
@include('site.partials.sprite')
<div class="progress" id="progress" aria-hidden="true"></div>
<header class="header" id="header">
  <div class="container hbar">
    <button class="burger" id="burger" type="button" aria-label="{{ __('Menüyü aç') }}" aria-expanded="false" aria-controls="mnav"><span></span></button>
    <a class="logo" href="{{ Locales::home() }}" aria-label="{{ Site::name() }} – {{ __('Ana sayfa') }}"><img src="{{ Site::logoLight() }}" alt="{{ Site::name() }}" width="640" height="227"></a>
    <div class="hright">
      @include('site.partials.social', ['variant' => 'h'])
      @if (count($alternates) > 1)
      <div class="langsel" id="langsel"><button class="langsel__btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="langmenu" aria-label="{{ __('Dil seçimi') }}: {{ Locales::name($lang) }}"><i class="fl fl--{{ Locales::flag($lang) }}" aria-hidden="true"></i><span>{{ strtoupper($lang) }}</span><svg class="icon langsel__chev" aria-hidden="true"><use href="#i-chev"/></svg></button><ul class="langsel__menu" id="langmenu">
        @foreach ($alternates as $code => $alt)<li><a href="{{ $alt['url'] }}" lang="{{ $code }}" hreflang="{{ $code }}" @if ($code === $lang) aria-current="true" @endif><i class="fl fl--{{ Locales::flag($code) }}" aria-hidden="true"></i>{{ Locales::name($code) }}<small>{{ strtoupper($code) }}</small></a></li>@endforeach
      </ul></div>
      @endif
    </div>
  </div>
</header>
<nav class="mnav" id="mnav" data-lenis-prevent aria-label="{{ __('Ana menü') }}">
  <div class="mnav__panel">
    <div class="container mnav__in">
      <ul class="mnav__main">
        @foreach ($primary as $i => $item)
          @php $isProducts = $productsUrl !== '' && SiteNavigation::samePath($item['url'], $productsUrl) && $mega !== []; @endphp
          <li style="--i:{{ $i }}" @if ($isProducts || $item['children']) class="has-sub" @endif><a href="{{ $item['url'] }}" @if ($item['current']) aria-current="page" @endif><span>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>{{ $item['label'] }}</a>
          @if ($isProducts)<ul class="mnav__sub">@foreach ($mega as ['category' => $cat, 'label' => $label])<li><a href="{{ $cat->url() }}" data-cat="{{ $cat->slug }}">{{ $label }}</a></li>@endforeach</ul>
          @elseif ($item['children'])<ul class="mnav__links">@foreach ($item['children'] as $child)<li><a href="{{ $child['url'] }}" @if ($child['current']) aria-current="page" @endif>{{ $child['label'] }}</a></li>@endforeach</ul>@endif
          </li>
        @endforeach
      </ul>
      @if ($mega)
      <div class="mnav__prod"><div class="mnav__head"><p class="mnav__lbl">{{ __('Ürünler') }}</p><div class="mtabs" role="tablist">
        @foreach ($mega as $c => ['category' => $cat, 'label' => $label])<button type="button" class="mtab @if ($c === 0) is-on @endif" role="tab" data-cat="{{ $cat->slug }}" aria-selected="{{ $c === 0 ? 'true' : 'false' }}">{{ $label }}<small>{{ trans_choice(':count ürün', $cat->activeProducts->count(), ['count' => $cat->activeProducts->count()]) }}</small></button>@endforeach
        </div>@if ($productsUrl)<a class="mnav__all" href="{{ $productsUrl }}">{{ __('Tüm ürünler') }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>@endif</div>
        @foreach ($mega as $c => ['category' => $cat, 'label' => $label, 'products' => $items])
        <div class="mnav__grid mpane @if ($c === 0) is-on @endif" role="tabpanel" data-cat="{{ $cat->slug }}" @if ($c > 0) hidden @endif>
          @foreach ($items as $p => ['product' => $product, 'label' => $name])<a class="mp" style="--i:{{ $p }}" href="{{ $product->url() }}"><span class="mp__img"><img src="{{ $product->coverUrl() }}"{!! \App\Support\ImageVariants::attributes($product->coverUrl(), '150px') !!} alt="" loading="lazy"></span><span class="mp__t">{{ $name }}@if ($product->menu_note)<small>{{ $product->menu_note }}</small>@endif</span></a>@endforeach
          <a class="mp mp--cat" style="--i:{{ $cat->activeProducts->count() }}" href="{{ $cat->url() }}"><span class="mp__img"><svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></span><span class="mp__t">{{ __('Kategoriyi aç') }}<small>{{ $label }}</small></span></a>
        </div>
        @endforeach
        @if ($catalog = Site::localized('catalog_url'))<a class="mnav__cat" href="{{ $catalog }}"><svg class="icon" aria-hidden="true"><use href="#i-download"/></svg>{{ __('Ürün kataloğunu indir') }}<small>{{ __('PDF · tüm modeller') }}</small></a>@endif
      </div>
      @endif
    </div>
    <div class="container mnav__foot">
      @if ($contact['phone'])<a href="{{ $contact['phone_href'] }}"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg>{{ $contact['phone'] }}</a>@endif
      @if ($contact['email'])<a href="mailto:{{ $contact['email'] }}"><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg>{{ $contact['email'] }}</a>@endif
      @if ($contact['address_short'])<a href="{{ Site::contactHref($blocks ?? []) }}"><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg>{{ $contact['address_short'] }}</a>@endif
      @include('site.partials.social', ['variant' => 'm'])
    </div>
  </div>
  <div class="mnav__veil" aria-hidden="true"></div>
</nav>

<main id="icerik">
@yield('content')
</main>
@yield('after_main')
@stack('after_main')

@include('site.partials.footer', ['footer' => \App\Support\FooterLayout::render()])
@if ($wa = Site::whatsapp())
<a class="wa-fab" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="{{ __('WhatsApp ile yazın') }}"><svg class="icon" aria-hidden="true" style="width:28px;height:28px;stroke:#04120A"><use href="#i-wa"/></svg></a>
@endif

<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>
@php
    $i18n = [
    'msgs' => ['ad' => __('Lütfen adınızı yazın.'), 'telefon' => __('Lütfen telefon numaranızı yazın.'), 'eposta' => __('Geçerli bir e-posta adresi yazın.'), 'mesaj' => __('Lütfen mesajınızı yazın.'), 'kvkk' => __('Devam etmek için onay vermelisiniz.')],
    'cur' => ['vid' => __('İZLE'), 'pn' => '', 'cat' => __('İNCELE')],
    'video' => __('Video: '), 'image' => __('Görsel '), 'page' => __('Sayfa '),
];
@endphp
<script>window.I18N={!! json_encode($i18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script src="/site/js/site.js?v={{ @filemtime(public_path('site/js/site.js')) }}"></script>
<script src="/site/js/fixes.js?v={{ @filemtime(public_path('site/js/fixes.js')) }}"></script>
@unless ($home)<script src="/site/js/inner.js?v={{ @filemtime(public_path('site/js/inner.js')) }}"></script>@endunless
@foreach (array_unique($scripts ?? []) as $js)<script src="/site/js/{{ $js }}.js?v={{ @filemtime(public_path('site/js/'.$js.'.js')) }}"></script>@endforeach
@stack('scripts')
{!! Site::customCode('import_javascript', 'script') !!}
</body>
</html>
