@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<div class="cats">
@foreach (Ui::items($d['items'], 'title') as $i => $c)
<article class="cat {{ $i === 0 ? 'cat--lead ' : '' }}reveal"{!! Ui::delay($i, .1) !!}>
@if ($c['number'] ?? '')<span aria-hidden="true" class="cat__no">{{ $c['number'] }}</span>@endif
<div class="cat__txt">
@if ($c['tag'] ?? '')<span class="cat__tag">{{ $c['tag'] }}</span>@endif
<h3>{{ $c['title'] }}</h3>@if ($c['subtitle'] ?? '')<p class="sub">{{ $c['subtitle'] }}</p>@endif
@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif
@if ($chips = Ui::lines($c['chips'] ?? []))<ul class="cchips">@foreach ($chips as $chip)<li>{{ $chip }}</li>@endforeach</ul>@endif
@if (($c['link_label'] ?? '') && ($c['url'] ?? ''))<a class="go" {!! Ui::href($c['url']) !!}><span>{{ $c['link_label'] }}</span><i>{!! Ui::icon('arrow') !!}</i></a>@endif
</div>
@if ($c['image'] ?? '')<div class="cat__img">{!! Ui::img($c['image'], $c['image_alt'] ?? '', ['sizes' => $i === 0 ? '(min-width: 700px) 560px, 304px' : '221px']) !!}</div>@endif
</article>
@endforeach
</div>
</div>
</section>
