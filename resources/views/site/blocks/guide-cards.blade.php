@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<ul class="guide">
@foreach (Ui::items($d['items'], 'answer', 'question') as $i => $c)
<li class="card reveal"{!! Ui::delay($i, .06, 4) !!}><div class="card__body">
@if ($c['question'] ?? '')<p class="guide__q">{!! Ui::text($c['question']) !!}</p>@endif
<h3 class="guide__a">{!! Ui::icon('arrow') !!}{{ $c['answer'] ?? '' }}</h3>
@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif
@if (($c['link_label'] ?? '') && ($c['url'] ?? ''))<a class="link" {!! Ui::href($c['url']) !!}>{{ $c['link_label'] }}{!! Ui::icon('arrow') !!}</a>@endif
</div></li>
@endforeach
</ul>
</div>
</section>
