@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}><div class="container"><div class="seo">
<div class="seo__lead reveal">@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif @if ($d['title'])<h2 id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h2>@endif @if ($d['text'])<p>{!! Ui::text($d['text']) !!}</p>@endif</div>
<div class="seo__grid">@foreach (Ui::items($d['items'], 'title') as $i => $c)<article class="seo__c reveal"{!! Ui::delay($i, .07, 2) !!}><span class="seo__n">{{ sprintf('%02d', $i + 1) }}</span><h3>{{ $c['title'] }}</h3>{!! $c['content'] ?? '' !!}</article>@endforeach</div>
</div></div></section>
