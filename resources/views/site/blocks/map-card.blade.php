@php use App\Support\Blocks\Ui; @endphp
@php $q = urlencode(trim((string) $d['query'])); @endphp
<section {!! Ui::section($d, $block) !!}><div class="container">
@include('site.partials.section-head')
<div class="mapwrap reveal">@if ($q !== '')<iframe loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q={{ $q }}&amp;output=embed" title="{{ __('Harita: :yer', ['yer' => $d['card_title'] ?: $d['query']]) }}"></iframe>@endif
<div class="mapcard">@if ($d['tag'])<span class="tag">{!! Ui::icon('pin') !!} {{ $d['tag'] }}</span>@endif @if ($d['card_title'])<h3>{{ $d['card_title'] }}</h3>@endif @if ($d['address'])<p>{!! Ui::text($d['address']) !!}</p>@endif @if ($d['link_label'] && $q !== '')<a class="link" href="https://www.google.com/maps/search/?api=1&amp;query={{ $q }}" rel="noopener" target="_blank">{{ $d['link_label'] }}{!! Ui::icon('arrow') !!}</a>@endif</div></div>
</div></section>
