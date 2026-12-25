@php use App\Support\Blocks\Ui; @endphp
@php $items = Ui::items($d['items'], 'question'); $hid = Ui::headingId($d, $block); $link = $d['link_label'] && $d['link_url']; @endphp
<section {!! Ui::section($d, $block) !!}>
@if ($d['layout'] === 'side')
<div class="container faq-wrap">
<div class="faq-side reveal">
<div class="sec-head">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<h2 id="{{ $hid }}">{{ $d['title'] }}</h2>@endif
@if ($d['text'])<p>{!! Ui::text($d['text']) !!}</p>@endif
@if ($link)<a class="link" {!! Ui::href($d['link_url']) !!}>{{ $d['link_label'] }}{!! Ui::icon('arrow') !!}</a>@endif
</div>
@if ($d['image'])<figure class="faq-side__img">{!! Ui::img($d['image'], $d['image_alt'], ['style' => $d['contain'] ? 'object-fit:contain;background:var(--tint)' : '', 'sizes' => '320px']) !!}</figure>@endif
</div>
<div class="faq reveal">
@foreach ($items as $i => $q)<details @if ($i === 0) open @endif><summary><h3>{{ $q['question'] }}</h3><i aria-hidden="true"></i></summary><div class="faq__a">{!! $q['answer'] ?? '' !!}</div></details>
@endforeach
</div>
</div>
@else
<div class="container{{ $d['layout'] === 'home' ? ' faq__grid' : '' }}">
@if ($d['layout'] === 'home')
<div class="faq__side reveal">@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<h2 id="{{ $hid }}" style="margin-bottom:14px">{{ $d['title'] }}</h2>@endif
@if ($d['text'])<p>{!! Ui::text($d['text']) !!}</p>@endif
@if ($link)<div class="btn-row" style="margin-top:20px"><a class="btn btn--sm" {!! Ui::href($d['link_url']) !!}>{{ $d['link_label'] }}{!! Ui::icon('arrow', 'icon arrow') !!}</a></div>@endif
{!! Ui::img($d['image'], $d['image_alt'], ['style' => $d['contain'] ? 'object-fit:contain;background:var(--tint)' : '', 'sizes' => '320px']) !!}</div>
@else
@include('site.partials.section-head', ['style' => 'title'])
@endif
<div class="acc reveal" @if ($d['layout'] === 'home') style="--d:.1s" @endif>
@foreach ($items as $i => $q)<details name="sss" @if ($i === 0) open @endif><summary><h3>{{ $q['question'] }}</h3></summary><div class="acc__b">{!! $q['answer'] ?? '' !!}</div></details>
@endforeach
</div>
</div>
@endif
</section>
