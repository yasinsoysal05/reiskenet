@php use App\Support\Blocks\Ui; @endphp
@php $small = -1; $big = -1; @endphp
<section {!! Ui::section($d, $block, 'section why') !!}>
<div class="container">
@include('site.partials.section-head')
<ul class="why__list{{ $d['layout'] === 'four' ? ' why__list--4' : '' }}">
@foreach (Ui::items($d['items'], 'title') as $i => $c)
@php
    $isBig = $d['layout'] === 'mixed' && trim((string) ($c['big_value'] ?? '')) !== '';
    $delay = $isBig ? Ui::delay(++$big, .08, 2) : ($d['layout'] === 'four' ? Ui::delay($i, .06, 4) : Ui::delay(++$small, .07, 3));
@endphp
<li class="why__c {{ $isBig ? 'why__c--big ' : '' }}reveal"{!! $delay !!}><span class="why__n">{{ sprintf('%02d', $i + 1) }}</span>{!! Ui::icon($c['icon'] ?? '', 'icon why__i') !!}@if ($isBig)<span aria-hidden="true" class="why__big"><b @if (Ui::counts($c['big_value'])) data-count="{{ trim($c['big_value']) }}" @endif>{{ $c['big_value'] }}</b>@if ($c['big_unit'] ?? '')<small>{{ $c['big_unit'] }}</small>@endif</span>@endif<h3>{{ $c['title'] }}</h3>@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif</li>
@endforeach
</ul>
</div>
</section>
