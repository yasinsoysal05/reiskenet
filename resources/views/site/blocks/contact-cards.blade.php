@php use App\Support\Blocks\Ui; @endphp
@php
    $contact = \App\Support\Site::contact();
    $icons = ['phone' => 'phone', 'mail' => 'mail', 'whatsapp' => 'wa'];
@endphp
<section {!! Ui::section($d, $block) !!}><div class="container"><ul class="cx">
@foreach (Ui::items($d['items'], 'title') as $i => $c)
@php
    $kind = $c['kind'] ?? 'link';
    $url = Ui::target(['action' => $kind] + $c);
    $value = trim((string) ($c['value'] ?? '')) ?: ['phone' => $contact['phone'], 'mail' => $contact['email']][$kind] ?? '';
@endphp
<li class="reveal"{!! Ui::delay($i, .06, 4) !!}><span class="cx__i">{!! Ui::icon($icons[$kind] ?? $c['icon'] ?? '') !!}</span><h3>{{ $c['title'] }}</h3>@if ($value !== '')<p class="cx__v">@if ($url && in_array($kind, ['phone', 'mail'], true))<a href="{{ $url }}">{{ $value }}</a>@else{{ $value }}@endif</p>@endif @if ($url && ($c['link_label'] ?? ''))<a class="link" {!! Ui::href($url) !!}>{{ $c['link_label'] }}{!! Ui::icon('arrow') !!}</a>@endif</li>
@endforeach
</ul></div></section>
