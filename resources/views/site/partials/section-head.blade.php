{{-- Bölüm başlığı. $style: simple (alt alta) | title (büyük başlık) | split (açıklama sağda). --}}
@php $style = $style ?? ($d['head_style'] ?? 'simple'); $hid = \App\Support\Blocks\Ui::headingId($d, $block); $text = $d['text'] ?? ''; @endphp
@if ($d['eyebrow'] || $d['title'] || $text)
@if ($style === 'split')
<div class="shead reveal"><div>@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif @if ($d['title'])<h2 class="split" id="{{ $hid }}">{{ $d['title'] }}</h2>@endif</div>
@if ($text)<p>{!! \App\Support\Blocks\Ui::text($text) !!}</p>@endif</div>
@elseif ($style === 'title')
<div class="sec-title reveal"><div>@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif @if ($d['title'])<h2 class="split" id="{{ $hid }}">{{ $d['title'] }}</h2>@endif @if ($text)<p style="margin-top:14px">{!! \App\Support\Blocks\Ui::text($text) !!}</p>@endif</div></div>
@else
<div class="sec-head reveal">@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif @if ($d['title'])<h2 id="{{ $hid }}">{{ $d['title'] }}</h2>@endif @if ($text)<p>{!! \App\Support\Blocks\Ui::text($text) !!}</p>@endif</div>
@endif
@endif
