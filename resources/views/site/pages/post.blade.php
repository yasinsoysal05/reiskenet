{{-- Blog yazısı: üst görsel + başlık, içerik (rich-text blokları) + içindekiler + yan çağrı, önceki / sonraki, ilgili yazılar, alt çağrı. --}}
@extends('site.layout')

@php
    use App\Support\Locales;
    use App\Support\Site;
    use App\Support\SiteNavigation;

    [$body, $toc] = \App\Support\Blog::prepare(\App\Support\ImageVariants::rewriteHtml($post->bodyHtml()));
    $bodyLang = trim((string) $post->body_lang);
    $wa = Site::whatsapp();
    $contactUrl = $contactUrl ?? '';
    $productsUrl = SiteNavigation::productsUrl();
@endphp

@section('content')
<section class="ph ph--sm ph--post" aria-labelledby="h-sayfa">
  @if ($hero = $post->heroUrl())<div class="ph__bg" aria-hidden="true"><img src="{{ $hero }}"{!! \App\Support\ImageVariants::attributes($hero, '100vw') !!} alt="" fetchpriority="high" decoding="async"></div>@endif
  <div class="container ph__body">
    <nav class="breadcrumb" aria-label="breadcrumb"><ol><li><a href="{{ Locales::home() }}">{{ __('Ana Sayfa') }}</a></li>@if ($listUrl)<li><a href="{{ $listUrl }}">{{ __('Blog') }}</a></li>@endif<li><span aria-current="page">{{ $post->title }}</span></li></ol></nav>
    <p class="eyebrow">{{ __('Blog') }}{{ $bodyLang !== '' ? ' · '.strtoupper($bodyLang) : '' }}</p>
    <h1 id="h-sayfa" class="split">{{ $post->title }}</h1>
    <div class="meta">@if ($post->tag)<span class="tag">{{ $post->tag }}</span>@endif<span><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>{{ __(':n dk okuma', ['n' => \App\Support\Blog::minutes($body)]) }}</span></div>
  </div>
</section>
<section class="section light is-white"><div class="container">
  <div class="art">
    <article class="prose prose--post" @if ($bodyLang !== '') lang="{{ $bodyLang }}" @endif>{!! $body !!}</article>
    <aside class="art__side">
      @if (count($toc) >= 2)<nav class="toc" aria-label="{{ __('İçindekiler') }}"><p class="toc__t">{{ __('İçindekiler') }}</p>@foreach ($toc as $row)<a href="#{{ $row[0] }}">{{ $row[1] }}</a>@endforeach</nav>@endif
      <div class="sidecta"><img src="/site/img/r-pro-25-plus-kenet-makinesi.webp"{!! \App\Support\ImageVariants::attributes('/site/img/r-pro-25-plus-kenet-makinesi.webp', '(min-width: 1000px) 288px, 100vw') !!} alt="" width="1208" height="765" loading="lazy" decoding="async"><h3>{{ __('Kenet çatı makinesi mi arıyorsunuz?') }}</h3><p>{{ __('R-Pro serisi için fiyat ve teslim süresini aynı gün bildirelim.') }}</p>@if ($contactUrl)<a class="btn btn--sm" href="{{ $contactUrl }}">{{ __('Bilgi alın') }}<svg class="icon arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>@endif @if ($wa)<a class="btn btn--sm btn--wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-wa"/></svg>WhatsApp</a>@endif @if ($productsUrl)<a class="link" href="{{ $productsUrl }}" style="color:#fff">{{ __('Ürünleri inceleyin') }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>@endif</div>
    </aside>
  </div>
  @if ($prev || $next)
  <nav class="postnav" aria-label="{{ __('Yazılar') }}">@if ($prev)<a class="card" href="{{ $prev->url() }}"><span><svg class="icon" aria-hidden="true"><use href="#i-prev"/></svg> {{ __('Önceki yazı') }}</span><b>{{ $prev->title }}</b></a>@else<span></span>@endif @if ($next)<a class="card postnav__n" href="{{ $next->url() }}"><span>{{ __('Sonraki yazı') }} <svg class="icon" aria-hidden="true"><use href="#i-next"/></svg></span><b>{{ $next->title }}</b></a>@endif</nav>
  @endif
</div></section>
@if ($related->isNotEmpty())
<section class="section light"><div class="container"><div class="rel"><h2 class="split">{{ __('İlgili yazılar') }}</h2><ul class="bgrid">@foreach ($related as $i => $p)@include('site.partials.blog-card', ['post' => $p, 'i' => $i, 'lazy' => true])@endforeach</ul></div></div></section>
@endif
@if ($bodyLang === '')
<section class="cta2" aria-labelledby="h-cta2"><div class="container"><h2 id="h-cta2" class="split">{{ __('Projeniz için doğru makineyi birlikte seçelim') }}</h2><p>{{ __('Malzemenizi ve tava boyunuzu anlatın, size uygun modeli aynı gün bildirelim.') }}</p><div class="btn-row">@if ($contactUrl)<a class="btn" href="{{ $contactUrl }}">{{ __('Bilgi alın') }}<svg class="icon arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>@endif @if ($wa)<a class="btn btn--wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-wa"/></svg>{{ __("WhatsApp'tan yazın") }}</a>@endif @if ($productsUrl)<a class="btn btn--ghost" href="{{ $productsUrl }}">{{ __('Ürünleri incele') }}</a>@endif</div></div></section>
@endif
@endsection
