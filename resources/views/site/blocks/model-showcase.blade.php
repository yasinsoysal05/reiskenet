@php use App\Support\Blocks\Ui; @endphp
@php $items = Ui::items($d['items'], 'title'); @endphp
@if ($items)
<section {!! Ui::section($d, $block, 'series', false) !!}>
<div class="series__track" id="seriesTrack" style="--n:{{ count($items) }}"><div class="series__stick"><div class="container" style="display:contents"><div class="series__txt" id="seriesTxt">
<div class="series__head">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<h2 id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h2>@endif
@if ($d['text'])<p>{!! Ui::text($d['text']) !!}</p>@endif
</div>
<div class="mdls">
@foreach ($items as $i => $m)
<article class="mdl{{ $i === 0 ? ' is-active' : '' }}">{!! Ui::img($m['image'] ?? '', $m['image_alt'] ?? '', ['class' => 'm-img', 'sizes' => '(min-width: 1000px) 563px, 221px']) !!}
@if ($m['kicker'] ?? '')<p class="mdl__k">{{ $m['kicker'] }}</p>@endif<h3>{{ $m['title'] }}</h3>
@if ($m['text'] ?? '')<p>{!! Ui::text($m['text']) !!}</p>@endif
@if ($specs = Ui::items($m['specs'] ?? [], 'label', 'value'))<dl class="spec">@foreach ($specs as $s)<div><dt>{{ $s['label'] ?? '' }}</dt><dd>{{ $s['value'] ?? '' }}@if ($s['unit'] ?? '')<small>{{ $s['unit'] }}</small>@endif</dd></div>@endforeach</dl>@endif
@if ($buttons = Ui::buttons($m['buttons'] ?? [], 'btn btn--sm'))<div class="btn-row">{!! $buttons !!}</div>@endif
</article>
@endforeach
</div>
</div></div></div></div>
</section>
@endif
