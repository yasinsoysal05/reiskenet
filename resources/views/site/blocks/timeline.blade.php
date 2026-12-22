@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}><div class="container">
@include('site.partials.section-head')
<ol class="tl2">
@foreach (Ui::items($d['items'], 'year') as $y)
<li class="tl2__y reveal"><span class="tl2__year">{{ $y['year'] }}</span><ul class="tl2__ev">@foreach (Ui::items($y['events'] ?? [], 'title') as $ev)<li><b>{{ $ev['title'] }}</b>@if ($ev['place'] ?? '')<span>{!! Ui::icon('pin') !!}{{ $ev['place'] }}</span>@endif</li>@endforeach</ul></li>
@endforeach
</ol>
</div></section>
