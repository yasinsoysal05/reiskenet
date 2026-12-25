@php use App\Support\Blocks\Ui; @endphp
@php
    $stats = Ui::items($d['stats'], 'value', 'label');
    $poster = \App\Support\Site::media($d['image']);
    $video = \App\Support\Site::media($d['video']);
@endphp
<section {!! Ui::section($d, $block, 'hero is-dark', false) !!}>
<div aria-hidden="true" class="hero__media">
{{-- Videonun posteri aynı dosyadır: küçük sürüm verilirse görsel iki kez iner. --}}
{!! Ui::img($d['image'], '', ['high' => true] + ($video ? [] : ['sizes' => '100vw'])) !!}
@if ($video)<video data-src="{{ $video }}" id="heroVideo" loop muted playsinline poster="{{ $poster }}" preload="none"></video>@endif
</div>
<div class="container hero__body">
<div class="hero__copy">
@if ($d['eyebrow'])<p class="eyebrow reveal">{{ $d['eyebrow'] }}</p>@endif
<h1 class="split" id="{{ Ui::headingId($d, $block) }}">@foreach (Ui::lines(preg_split('/\R/', (string) $d['title'])) as $line)<span class="hl">{!! Ui::emphasis($line) !!}</span> @endforeach</h1>
@if ($buttons = Ui::buttons($d['buttons']))<div class="btn-row reveal" style="--d:.55s">{!! $buttons !!}</div>@endif
</div>
@if ($d['scroll_label'] && $d['scroll_url'])<a aria-label="{{ __('Aşağı kaydır') }}" class="hero__scroll" href="{{ $d['scroll_url'] }}"><span>{{ $d['scroll_label'] }}</span><i></i></a>@endif
</div>
@if ($stats)
<div aria-label="{{ __('Rakamlarla REİS') }}" class="stats"><div class="container"><ul>
@foreach ($stats as $s)
<li><b>@if (Ui::counts($s['value'] ?? '')){!! Ui::counter($s['value']) !!}@else{{ $s['value'] ?? '' }}@endif{!! trim($s['suffix'] ?? '') !== '' ? '<sup>'.e($s['suffix']).'</sup>' : '' !!}</b><span>{{ $s['label'] ?? '' }}</span></li>
@endforeach
</ul></div></div>
@endif
</section>
