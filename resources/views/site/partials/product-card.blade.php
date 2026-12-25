@php
    $delay = $i ? rtrim(rtrim(number_format(($i % 5) * 0.06, 2, '.', ''), '0'), '.') : null;
    $text = $product->card_text ?: \Illuminate\Support\Str::limit((string) $product->summary, 110);
@endphp
@if (($style ?? 'tile') === 'card')
<a class="product card card--hover reveal" href="{{ $product->url() }}" @if ($delay) style="--d:{{ $delay }}s" @endif>
  <div class="media"><img alt="{{ $product->cover_alt ?: $product->title }}" decoding="async" loading="lazy" src="{{ $product->coverUrl() }}"{!! \App\Support\ImageVariants::attributes($product->coverUrl(), '(min-width: 1000px) 400px, (min-width: 700px) 50vw, 100vw') !!}></div>
  <div class="card__body"><h3>{{ $product->name() }}</h3>@if ($text)<p>{{ $text }}</p>@endif @if ($chips = $product->chips())<ul class="chips">@foreach ($chips as $chip)<li class="chip">{{ $chip }}</li>@endforeach</ul>@endif</div>
</a>
@else
<a class="pc{{ $product->card_photo ? ' pc--photo' : '' }} reveal" href="{{ $product->url() }}" @if ($delay) style="--d:{{ $delay }}s" @endif><span class="pc__img"><img alt="{{ $product->cover_alt ?: $product->title }}" decoding="async" loading="lazy" src="{{ $product->coverUrl() }}"{!! \App\Support\ImageVariants::attributes($product->coverUrl(), '(min-width: 1000px) 400px, (min-width: 700px) 50vw, 100vw') !!}></span><span aria-hidden="true" class="pc__go"><svg aria-hidden="true" class="icon arrow"><use href="#i-arrow"></use></svg></span><span class="pc__name">{{ $product->name() }}</span><span class="pc__more"><b>{{ $product->name() }}</b><span>{{ $text }}</span><em>{{ __('İncele') }}<svg aria-hidden="true" class="icon arrow"><use href="#i-arrow"></use></svg></em></span></a>
@endif
