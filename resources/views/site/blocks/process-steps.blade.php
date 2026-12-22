@php use App\Support\Blocks\Ui; @endphp
@php $items = Ui::items($d['items'], 'title'); @endphp
<section {!! Ui::section($d, $block) !!}><div class="container">
@include('site.partials.section-head')
<ol class="proc reveal" style="--n:{{ max(1, count($items)) }}">@foreach ($items as $i => $c)<li><span class="proc__n">{{ sprintf('%02d', $i + 1) }}</span><h3>{{ $c['title'] }}</h3>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</li>@endforeach</ol>
</div></section>
