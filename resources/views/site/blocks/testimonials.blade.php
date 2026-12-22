@php use App\Support\Blocks\Ui; @endphp
@php $items = Ui::items($d['items'], 'text'); @endphp
@if ($d['layout'] === 'slider')
<section {!! Ui::section($d, $block, 'section rev', false) !!}>
<div class="container">@include('site.partials.section-head', ['style' => 'split'])</div>
<div class="rev__mask"><div class="rev__row" id="revRow">
@foreach ($items as $q)<figure class="spot"><blockquote><p>{!! Ui::text($q['text']) !!}</p></blockquote><figcaption>{{ $q['name'] ?? '' }}@if ($q['role'] ?? '')<small>{{ $q['role'] }}</small>@endif</figcaption></figure>
@endforeach
</div></div>
<div class="container rev__ctrl">
<span class="rev__hint">{{ $d['hint'] }}</span>
<div class="rev__btns">
<button aria-label="{{ __('Önceki yorum') }}" class="rev__btn" id="revPrev" type="button">{!! Ui::icon('prev') !!}</button>
<button aria-label="{{ __('Sonraki yorum') }}" class="rev__btn" id="revNext" type="button">{!! Ui::icon('next') !!}</button>
</div>
</div>
</section>
@else
<section {!! Ui::section($d, $block) !!}><div class="container">
@include('site.partials.section-head', ['style' => 'title'])
<ul class="quotes">@foreach ($items as $i => $q)<li class="spot reveal"{!! Ui::delay($i, .08, 3) !!}><blockquote><p>{!! Ui::text($q['text']) !!}</p></blockquote><figcaption>{{ $q['name'] ?? '' }}@if ($q['role'] ?? '')<small>{{ $q['role'] }}</small>@endif</figcaption></li>@endforeach</ul>
</div></section>
@endif
