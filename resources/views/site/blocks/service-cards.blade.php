@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}><div class="container">
@include('site.partials.section-head')
<ul class="svc">@foreach (Ui::items($d['items'], 'title') as $i => $c)<li class="reveal"{!! Ui::delay($i, .08, 3) !!}><span aria-hidden="true" class="svc__n">{{ sprintf('%02d', $i + 1) }}</span>{!! Ui::icon($c['icon'] ?? '') !!}<h3>{{ $c['title'] }}</h3>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</li>@endforeach</ul>
</div></section>
