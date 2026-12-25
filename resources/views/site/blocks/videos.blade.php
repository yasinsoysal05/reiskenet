@php
    $items = array_values(array_filter((array) $d['items'], fn ($v) => ! empty($v['youtube'])));
    $ytId = function (string $value): string {
        if (preg_match('~(?:v=|youtu\.be/|shorts/|embed/)([A-Za-z0-9_-]{6,})~', $value, $m)) {
            return $m[1];
        }

        return preg_replace('~[^A-Za-z0-9_-]~', '', $value);
    };
@endphp
<section class="section light is-white"><div class="container"><ul class="vgrid">
@foreach ($items as $i => $v)
@php $id = $ytId((string) $v['youtube']); $delay = ($i % 3) * 0.06; $img = ! empty($v['image']) ? \App\Support\Site::media($v['image']) : 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg'; @endphp
<li class="vi reveal" @if ($delay > 0) style="--d:{{ number_format($delay, 2, '.', '') }}s" @endif><button type="button" class="vi__btn" data-yt="{{ $id }}" data-short="{{ ! empty($v['is_short']) ? 1 : 0 }}" aria-label="{{ __('Videoyu oynat: ') }}{{ $v['title'] ?? '' }}"><span class="vi__im"><img src="{{ $img }}"{!! \App\Support\ImageVariants::attributes($img, '(min-width: 700px) 300px, 50vw') !!} alt="" {!! $i < 6 ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async"><span class="lite-yt__play"><i class="ring" aria-hidden="true"></i><svg class="icon" aria-hidden="true"><use href="#i-play"/></svg></span></span><h3>{{ $v['title'] ?? '' }}</h3></button></li>
@endforeach
</ul></div></section>
@push('after_main')
<dialog class="vmodal on-dark" id="vm" aria-label="{{ __('Video oynatıcı') }}"><button class="lightbox__btn vmodal__x" type="button" data-vm="close" aria-label="{{ __('Kapat') }}"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button><div class="vmodal__box" id="vmBox"></div></dialog>
@endpush
@pushOnce('scripts')
<script src="/site/js/galeri.js?v={{ @filemtime(public_path('site/js/galeri.js')) }}"></script>
@endPushOnce
