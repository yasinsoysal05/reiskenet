@php use App\Support\Blocks\Ui; @endphp
@php $list = Ui::items($d['list'], 'label'); @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<ul class="panels clip" id="panels">
@foreach (Ui::items($d['items'], 'title', 'image') as $i => $p)
<li class="pn{{ $i === 0 ? ' is-active' : '' }}" tabindex="0">{!! Ui::img($p['image'] ?? '', $p['image_alt'] ?? '') !!}<span class="pn__n">{{ sprintf('%02d', $i + 1) }}</span><div class="pn__in"><h3>{{ $p['title'] ?? '' }}</h3>@if ($p['text'] ?? '')<p>{!! Ui::text($p['text']) !!}</p>@endif</div></li>
@endforeach
</ul>
@if ($list || $d['list_title'])
<div class="mats reveal">
<div>@if ($d['list_title'])<h3>{{ $d['list_title'] }}</h3>@endif @if ($d['list_text'])<p>{!! Ui::text($d['list_text']) !!}</p>@endif</div>
@if ($list)<ul>@foreach ($list as $l)<li>{{ $l['label'] }}@if ($l['value'] ?? '')<span>{{ $l['value'] }}</span>@endif</li>@endforeach</ul>@endif
</div>
@endif
</div>
</section>
