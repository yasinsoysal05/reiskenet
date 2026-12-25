{{-- Ürün üst alanı: konum yolu, galeri + video, ad, özet, öne çıkan değerler, rozetler, butonlar. Ürün adı ve kategorisi ürün kaydından gelir. --}}
@php
    use App\Support\Blocks\Ui;
    use App\Support\Locales;
    use App\Support\Site;
    use App\Support\SiteNavigation;

    $product = $ctx['product'] ?? null;
    $gallery = array_values(array_filter(Ui::items($d['gallery'], 'image'), fn ($g) => Site::media($g['image']) !== ''));
    foreach ($gallery as $i => $g) {
        $gallery[$i]['src'] = Site::media($g['image']);
        $gallery[$i]['alt'] = Site::alt($g['image'], $g['alt'] ?? '');
        $gallery[$i]['size'] = Ui::size($gallery[$i]['src']);
    }
    $main = $gallery[0] ?? null;
    $video = \App\Support\VideoEmbed::parse($d['video'])['id'] ?? preg_replace('~[^A-Za-z0-9_-]~', '', (string) $d['video']);
    $videoImage = Site::media($d['video_image']) ?: 'https://i.ytimg.com/vi/'.$video.'/hqdefault.jpg';
    $videoTitle = $d['video_title'] ?: $product?->title;
    $count = count($gallery) + ($video !== '' ? 1 : 0);
    $specs = Ui::items($d['specs'], 'label');
    $badges = Ui::items($d['badges'], 'label');
@endphp
@if ($product)
<section class="pdp" aria-labelledby="h-urun">
  <div class="container">
    <nav class="breadcrumb" aria-label="breadcrumb">
      <ol>
        <li><a href="{{ Locales::home() }}">{{ __('Ana Sayfa') }}</a></li>
        @if ($productsUrl = SiteNavigation::productsUrl())<li><a href="{{ $productsUrl }}">{{ __('Ürünler') }}</a></li>@endif
        @if ($category = $product->category)<li><a href="{{ $category->url() }}">{{ $category->title }}</a></li>@endif
        <li><span aria-current="page">{{ $product->name() }}</span></li>
      </ol>
    </nav>
    <div class="pdp__grid">
      <div class="gallery" id="gallery" aria-label="{{ __(':urun görselleri', ['urun' => $product->name()]) }}" aria-roledescription="carousel">
        <div class="gallery__main sig">
          @if ($main)<button class="gallery__zoom" type="button" aria-label="{{ __('Görseli büyüt') }}"><img id="galleryMain" src="{{ $main['src'] }}" alt="{{ $main['alt'] }}" @if ($main['size']) width="{{ $main['size'][0] }}" height="{{ $main['size'][1] }}" @endif fetchpriority="high" decoding="async"></button>@endif
          @if ($count > 1)
          <button class="gallery__nav gallery__nav--prev" type="button" aria-label="{{ __('Önceki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-prev"/></svg></button>
          <button class="gallery__nav gallery__nav--next" type="button" aria-label="{{ __('Sonraki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-next"/></svg></button>
          @endif
          @if ($video !== '')
          <div class="gallery__video" id="galleryVideo" hidden>
            <button type="button" class="gallery__vbtn" data-yt="{{ $video }}" aria-label="{{ __('Videoyu oynat: ') }}{{ $videoTitle }}"><img src="{{ $videoImage }}" alt="" width="640" height="360" loading="lazy" decoding="async"><span class="lite-yt__play"><i class="ring" aria-hidden="true"></i><svg class="icon" aria-hidden="true"><use href="#i-play"/></svg></span></button>
          </div>
          @endif
          @if ($count > 1)<span class="gallery__count" id="galleryCount" aria-live="polite">1 / {{ $count }}</span>@endif
        </div>
        @if ($count > 1)
        <div class="gallery__thumbs" role="group" aria-label="{{ __('Küçük resimler') }}">
          @foreach ($gallery as $i => $g)
          <button class="gallery__thumb" type="button" @if ($i === 0) aria-current="true" @endif @if ($g['size']) data-w="{{ $g['size'][0] }}" data-h="{{ $g['size'][1] }}" @endif @if (! empty($g['photo'])) data-photo @endif><img src="{{ $g['src'] }}"{!! \App\Support\ImageVariants::attributes($g['src'], '80px') !!} alt="{{ $g['alt'] }}" @if ($g['size']) width="{{ $g['size'][0] }}" height="{{ $g['size'][1] }}" @endif {!! $i > 0 ? 'loading="lazy" ' : '' !!}decoding="async"></button>
          @if ($i === 0 && $video !== '')
          <button class="gallery__thumb gallery__thumb--video" type="button" data-video="{{ $video }}" data-w="640" data-h="360" data-photo><img src="{{ $videoImage }}" alt="{{ $videoTitle }}" width="640" height="360" loading="lazy" decoding="async"><span class="gt-play" aria-hidden="true"><svg class="icon"><use href="#i-play"/></svg></span></button>
          @endif
          @endforeach
        </div>
        @endif
      </div>

      <div class="pdp__info">
        @if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
        <h1 id="h-urun" class="split">{{ $product->title }}</h1>
        @if ($d['text'])<p class="pdp__lead">{!! Ui::text($d['text']) !!}</p>@endif
        @if ($specs)
        <dl class="pdp__specs">
          @foreach ($specs as $s)<div><dt>{{ $s['label'] }}</dt><dd>{{ $s['value'] ?? '' }}@if (! empty($s['unit']))<small>{{ $s['unit'] }}</small>@endif</dd></div>@endforeach
        </dl>
        @endif
        @if ($badges)
        <ul class="badges" aria-label="{{ __('Belgeler ve garanti') }}">
          @foreach ($badges as $b)<li class="badge"><svg class="icon" aria-hidden="true"><use href="#i-{{ ($b['icon'] ?? '') ?: 'check' }}"/></svg>{{ $b['label'] }}</li>@endforeach
        </ul>
        @endif
        <div class="pdp__cta">
          <a class="btn" href="{{ isset($ctx['product']) ? \App\Support\Site::contactHref($ctx['product']->blocks) : '#iletisim' }}">{{ __('Bilgi Alın') }}<svg class="icon arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          @if ($wa = $product->whatsapp())<a class="btn btn--wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-wa"/></svg>{{ __("WhatsApp'tan Sor") }}</a>@endif
          @if ($d['brochure'])<a class="btn btn--ghost" href="{{ Site::media($d['brochure']) }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-download"/></svg>{{ $d['brochure_label'] ?: __('Katalog İndir') }}</a>@endif
          @if ($video !== '')<a class="btn btn--ghost" href="#video"><svg class="icon" aria-hidden="true"><use href="#i-play"/></svg>{{ __('Videoyu İzle') }}</a>@endif
        </div>
        @if ($d['note'])<p class="pdp__note">{{ $d['note'] }}</p>@endif
      </div>
    </div>
  </div>
</section>
@push('after_main')
<dialog class="lightbox on-dark" id="lightbox" aria-label="{{ __('Görsel büyütme') }}">
  <div class="lightbox__bar"><span id="lbCount">1 / {{ max(1, count($gallery)) }}</span><button class="lightbox__btn" type="button" data-lb="close" aria-label="{{ __('Kapat') }}"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button></div>
  <div class="lightbox__stage">
    <button class="lightbox__btn" type="button" data-lb="-1" aria-label="{{ __('Önceki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-prev"/></svg></button>
    <img id="lbImg" src="" alt="" width="1200" height="900">
    <button class="lightbox__btn" type="button" data-lb="1" aria-label="{{ __('Sonraki görsel') }}"><svg class="icon" aria-hidden="true"><use href="#i-next"/></svg></button>
  </div>
  <p class="lightbox__cap" id="lbCap"></p>
</dialog>
@endpush
@endif
