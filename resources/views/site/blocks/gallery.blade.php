@php $items = array_values(array_filter((array) $d['items'], fn ($g) => ! empty($g['image']))); @endphp
<section class="section light is-white"><div class="container"><ul class="gal" id="gal">
@foreach ($items as $i => $g)
<li class="gi reveal"><button type="button" data-i="{{ $i }}" aria-label="{{ __('Görseli büyüt: ') }}{{ $i + 1 }}"><img src="{{ \App\Support\Site::media($g['image']) }}"{!! \App\Support\ImageVariants::attributes(\App\Support\Site::media($g['image']), '(min-width: 700px) 300px, 50vw') !!} alt="{{ ($g['alt'] ?? '') ?: __('REİS R-Pro çatı kenet makinesi fotoğrafı ').($i + 1) }}" @if (! empty($g['width'])) width="{{ $g['width'] }}" height="{{ $g['height'] ?? '' }}" @endif {!! $i < 6 ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async"></button></li>
@endforeach
</ul></div></section>
@push('after_main')
<dialog class="lightbox on-dark" id="gl" aria-label="{{ __('Görsel büyütme') }}"><div class="lightbox__bar"><span id="glCount"></span><button class="lightbox__btn" type="button" data-gl="close" aria-label="{{ __('Kapat') }}"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button></div><div class="lightbox__stage"><button class="lightbox__btn" type="button" data-gl="-1" aria-label="{{ __('Önceki') }}"><svg class="icon" aria-hidden="true"><use href="#i-prev"/></svg></button><img id="glImg" src="" alt="" width="1200" height="900"><button class="lightbox__btn" type="button" data-gl="1" aria-label="{{ __('Sonraki') }}"><svg class="icon" aria-hidden="true"><use href="#i-next"/></svg></button></div></dialog>
@endpush
@pushOnce('scripts')
<script src="/site/js/gallery-full.js?v={{ @filemtime(public_path('site/js/gallery-full.js')) }}"></script>
<script src="/site/js/galeri.js?v={{ @filemtime(public_path('site/js/galeri.js')) }}"></script>
@endPushOnce
