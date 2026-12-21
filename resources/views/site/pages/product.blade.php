{{--
  Ürün sayfası: üst alan (konum yolu, galeri + video, özet değerler, rozetler, butonlar) ürün alanlarından;
  sayfanın geri kalanı (alt menü, genel bakış, teknik tablo, SSS, benzer ürünler, form) blok editöründen gelir.
--}}
@extends('site.layout')

@php
    use App\Support\Locales;
    use App\Support\Site;
    use App\Support\SiteNavigation;

    $gallery = array_values(array_filter((array) $product->gallery, fn ($g) => ! empty($g['image'])));
    $main = $gallery[0] ?? null;
    $video = trim((string) $product->video_id);
    $wa = Site::whatsapp(__('Merhaba, :urun hakkında detaylı bilgi almak istiyorum.', ['urun' => $product->name()]));
    $category = $product->category;
    $count = count($gallery) + ($video !== '' ? 1 : 0);
@endphp

@section('content')
<section class="pdp" aria-labelledby="h-urun">
  <div class="container">
    <nav class="breadcrumb" aria-label="breadcrumb">
      <ol>
        <li><a href="{{ Locales::home() }}">{{ __('Ana Sayfa') }}</a></li>
        @if ($productsUrl = SiteNavigation::productsUrl())<li><a href="{{ $productsUrl }}">{{ __('Ürünler') }}</a></li>@endif
        @if ($category)<li><a href="{{ $category->url() }}">{{ $category->title }}</a></li>@endif
        <li><span aria-current="page">{{ $product->name() }}</span></li>
      </ol>
    </nav>
    <div class="pdp__grid">
      <div class="gallery" id="gallery" aria-label="{{ __(':urun görselleri', ['urun' => $product->name()]) }}" aria-roledescription="carousel">
        <div class="gallery__main sig">
          @if ($main)<button class="gallery__zoom" type="button" aria-label="{{ __('Görseli büyüt') }}"><img id="galleryMain" src="{{ Site::media($main['image']) }}" alt="{{ $main['alt'] ?? '' }}" @if (! empty($main['width'])) width="{{ $main['width'] }}" height="{{ $main['height'] }}" @endif fetchpriority="high" decoding="async"></button>@endif
          @if ($count > 1)
          <button class="gallery__nav gallery__nav--prev" type="button" aria-label="{{ __('Önceki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-prev"/></svg></button>
          <button class="gallery__nav gallery__nav--next" type="button" aria-label="{{ __('Sonraki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-next"/></svg></button>
          @endif
          @if ($video !== '')
          <div class="gallery__video" id="galleryVideo" hidden>
            <button type="button" class="gallery__vbtn" data-yt="{{ $video }}" aria-label="{{ __('Videoyu oynat: ') }}{{ $product->video_title ?: $product->title }}"><img src="{{ $product->video_image ? Site::media($product->video_image) : 'https://i.ytimg.com/vi/'.$video.'/hqdefault.jpg' }}" alt="" width="640" height="360" loading="lazy" decoding="async"><span class="lite-yt__play"><i class="ring" aria-hidden="true"></i><svg class="icon" aria-hidden="true"><use href="#i-play"/></svg></span></button>
          </div>
          @endif
          @if ($count > 1)<span class="gallery__count" id="galleryCount" aria-live="polite">1 / {{ $count }}</span>@endif
        </div>
        @if ($count > 1)
        <div class="gallery__thumbs" role="group" aria-label="{{ __('Küçük resimler') }}">
          @foreach ($gallery as $i => $g)
          <button class="gallery__thumb" type="button" @if ($i === 0) aria-current="true" @endif @if (! empty($g['width'])) data-w="{{ $g['width'] }}" data-h="{{ $g['height'] }}" @endif @if (! empty($g['photo'])) data-photo @endif><img src="{{ Site::media($g['image']) }}" alt="{{ $g['alt'] ?? '' }}" @if (! empty($g['width'])) width="{{ $g['width'] }}" height="{{ $g['height'] }}" @endif {!! $i > 0 ? 'loading="lazy" ' : '' !!}decoding="async"></button>
          @if ($i === 0 && $video !== '')
          <button class="gallery__thumb gallery__thumb--video" type="button" data-video="{{ $video }}" data-w="640" data-h="360" data-photo><img src="{{ $product->video_image ? Site::media($product->video_image) : 'https://i.ytimg.com/vi/'.$video.'/hqdefault.jpg' }}" alt="{{ $product->video_title ?: $product->title }}" width="640" height="360" loading="lazy" decoding="async"><span class="gt-play" aria-hidden="true"><svg class="icon"><use href="#i-play"/></svg></span></button>
          @endif
          @endforeach
        </div>
        @endif
      </div>

      <div class="pdp__info">
        @if ($product->eyebrow)<p class="eyebrow">{{ $product->eyebrow }}</p>@endif
        <h1 id="h-urun" class="split">{{ $product->title }}</h1>
        @if ($product->summary)<p class="pdp__lead">{{ $product->summary }}</p>@endif
        @if ($specs = array_filter((array) $product->specs, fn ($s) => ($s['label'] ?? '') !== ''))
        <dl class="pdp__specs">
          @foreach ($specs as $s)<div><dt>{{ $s['label'] }}</dt><dd>{{ $s['value'] ?? '' }}@if (! empty($s['unit']))<small>{{ $s['unit'] }}</small>@endif</dd></div>@endforeach
        </dl>
        @endif
        @if ($badges = array_filter((array) $product->badges, fn ($b) => ($b['label'] ?? '') !== ''))
        <ul class="badges" aria-label="{{ __('Belgeler ve garanti') }}">
          @foreach ($badges as $b)<li class="badge"><svg class="icon" aria-hidden="true"><use href="#i-{{ $b['icon'] ?? 'check' }}"/></svg>{{ $b['label'] }}</li>@endforeach
        </ul>
        @endif
        <div class="pdp__cta">
          <a class="btn" href="#iletisim">{{ __('Bilgi Alın') }}<svg class="icon arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          @if ($wa)<a class="btn btn--wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-wa"/></svg>{{ __("WhatsApp'tan Sor") }}</a>@endif
          @if ($product->brochure)<a class="btn btn--ghost" href="{{ Site::media($product->brochure) }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-download"/></svg>{{ $product->brochure_label ?: __('Katalog İndir') }}</a>@endif
          @if ($video !== '')<a class="btn btn--ghost" href="#video"><svg class="icon" aria-hidden="true"><use href="#i-play"/></svg>{{ __('Videoyu İzle') }}</a>@endif
        </div>
        @if ($product->note)<p class="pdp__note">{{ $product->note }}</p>@endif
      </div>
    </div>
  </div>
</section>
{!! app(\App\Services\BlockService::class)->renderBlocks($blocks, 'frontend', $ctx) !!}
@endsection

@section('after_main')
<dialog class="lightbox on-dark" id="lightbox" aria-label="{{ __('Görsel büyütme') }}">
  <div class="lightbox__bar"><span id="lbCount">1 / {{ max(1, count($gallery)) }}</span><button class="lightbox__btn" type="button" data-lb="close" aria-label="{{ __('Kapat') }}"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button></div>
  <div class="lightbox__stage">
    <button class="lightbox__btn" type="button" data-lb="-1" aria-label="{{ __('Önceki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-prev"/></svg></button>
    <img id="lbImg" src="" alt="" width="1200" height="900">
    <button class="lightbox__btn" type="button" data-lb="1" aria-label="{{ __('Sonraki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-next"/></svg></button>
  </div>
  <p class="lightbox__cap" id="lbCap"></p>
</dialog>
<div class="mbar" role="region" aria-label="{{ __('Hızlı iletişim') }}">
  <a class="btn btn--sm" href="#iletisim">{{ __('Bilgi Alın') }}</a>
  @if ($wa)<a class="btn btn--sm btn--wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-wa"/></svg>WhatsApp</a>@endif
</div>
@endsection
