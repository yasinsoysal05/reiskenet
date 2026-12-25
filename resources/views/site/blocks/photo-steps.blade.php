@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<ol class="steps">
@foreach (Ui::items($d['items'], 'title') as $i => $c)
<li class="step card reveal"{!! Ui::delay($i, .08, 3) !!}>
@if ($c['image'] ?? '')<div class="media">{!! Ui::img($c['image'], $c['image_alt'] ?? '', ['sizes' => '(min-width: 1000px) 400px, (min-width: 700px) 50vw, 100vw']) !!}</div>@endif
<div class="card__body step__body">{!! Ui::icon($c['icon'] ?? '') !!}<div><span class="step__no">{{ sprintf('%02d', $i + 1) }}{{ ($c['tag'] ?? '') !== '' ? ' · '.$c['tag'] : '' }}</span><h3>{{ $c['title'] }}</h3></div>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</div>
</li>
@endforeach
</ol>
</div>
</section>
