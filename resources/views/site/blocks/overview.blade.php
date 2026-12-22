@php use App\Support\Blocks\Ui; @endphp
@php $numbers = Ui::items($d['numbers'], 'value'); $ticks = Ui::lines($d['ticks']); @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container"><div class="overview">
<div class="overview__text reveal">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<h2 id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h2>@endif
@if ($d['lead'])<p class="lead">{!! Ui::text($d['lead']) !!}</p>@endif
{!! $d['content'] !!}
@if ($ticks)<ul class="ticks">@foreach ($ticks as $t)<li>{{ $t }}</li>@endforeach</ul>@endif
</div>
@if ($d['side'] === 'image')
@if ($d['image'])<figure class="overview__fig reveal" style="--d:.1s">{!! Ui::img($d['image'], $d['image_alt']) !!}</figure>@endif
@elseif ($numbers)
<div class="bignums reveal" style="--d:.1s">@foreach ($numbers as $n)<div><span class="sp">{!! Ui::counter($n['value']) !!}@if ($n['unit'] ?? '')<small>{{ $n['unit'] }}</small>@endif</span><p>{{ $n['label'] ?? '' }}</p></div>@endforeach</div>
@endif
</div></div>
</section>
