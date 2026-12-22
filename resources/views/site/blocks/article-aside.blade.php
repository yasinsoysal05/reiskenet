@php use App\Support\Blocks\Ui; @endphp
@php $items = Ui::items($d['items'], 'title'); $aside = Ui::headingId($d, $block).'-liste'; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container article">
<div class="article__main reveal">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<h2 id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h2>@endif
@if ($d['lead'])<p class="lead">{!! Ui::text($d['lead']) !!}</p>@endif
@foreach (Ui::items($d['sections'], 'title', 'content') as $s)<div>@if ($s['title'] ?? '')<h3>{{ $s['title'] }}</h3>@endif{!! $s['content'] ?? '' !!}</div>
@endforeach
</div>
@if ($items)
<aside aria-labelledby="{{ $aside }}" class="article__side reveal" style="--d:.1s">
<h3 id="{{ $aside }}">{{ $d['aside_title'] }}</h3>
<ul class="adv">
@foreach ($items as $i => $c)<li @if (! empty($c['green'])) class="adv--green" @endif><span aria-hidden="true" class="sp">{{ sprintf('%02d', $i + 1) }}</span><h4>{{ $c['title'] }}</h4>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</li>
@endforeach
</ul>
</aside>
@endif
</div>
</section>
