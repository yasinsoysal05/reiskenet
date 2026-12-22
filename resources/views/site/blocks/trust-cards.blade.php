@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<ul class="trust-grid{{ $d['compact'] ? ' trust-grid--3' : '' }}">
@foreach (Ui::items($d['items'], 'title') as $i => $c)<li class="reveal"{!! Ui::delay($i, .05, 3) !!}>{!! Ui::icon($c['icon'] ?? '') !!}<h3>{{ $c['title'] }}</h3>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</li>
@endforeach
</ul>
</div>
</section>
