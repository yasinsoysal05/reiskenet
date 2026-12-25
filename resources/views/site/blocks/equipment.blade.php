@php use App\Support\Blocks\Ui; @endphp
@php $extras = Ui::items($d['extras'], 'title'); @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<ul class="equip grid-4">
@foreach (Ui::items($d['items'], 'title') as $i => $c)
<li class="card reveal"{!! Ui::delay($i, .06, 4) !!}>
@if ($c['image'] ?? '')<div class="media media--{{ ($c['fit'] ?? '') === 'pad' ? 'pad' : 'cover' }}">{!! Ui::img($c['image'], $c['image_alt'] ?? '', ['sizes' => '(min-width: 1000px) 300px, (min-width: 700px) 50vw, 100vw']) !!}</div>@endif
<div class="card__body">@if (! ($c['image'] ?? '')){!! Ui::icon($c['icon'] ?? '', 'icon eq-ic') !!}@endif<span class="equip__no">{{ sprintf('%02d', $i + 1) }}</span><h3>{{ $c['title'] }}</h3>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</div>
</li>
@endforeach
</ul>
@if ($extras)
<div class="extras">
@foreach ($extras as $i => $c)
<div class="extra card reveal"{!! Ui::delay($i, .08, 2) !!}>{!! Ui::img($c['image'] ?? '', $c['image_alt'] ?? '', ['class' => empty($c['contain']) ? '' : 'contain', 'sizes' => '(min-width: 700px) 150px, 100vw']) !!}<div>@if ($c['tag'] ?? '')<small>{{ $c['tag'] }}</small>@endif<h3>{{ $c['title'] }}</h3>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</div></div>
@endforeach
</div>
@endif
</div>
</section>
