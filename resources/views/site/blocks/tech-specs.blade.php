@php use App\Support\Blocks\Ui; @endphp
@php
    $rows = Ui::items($d['rows'], 'label');
    $forms = Ui::items($d['forms'], 'label', 'text');
    $highlights = Ui::items($d['highlights'], 'value');
    $ticks = Ui::lines($d['ticks']);
    $buttons = Ui::buttons($d['buttons'], 'btn btn--sm');
@endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<div class="tech">
<div class="reveal">
@if ($rows)<table class="spec-table">
@if ($d['caption'])<caption>{{ $d['caption'] }}</caption>@endif
<tbody>
@foreach ($rows as $r)<tr><th scope="row">{{ $r['label'] }}</th><td>{{ $r['value'] ?? '' }}@if ($r['note'] ?? '') <small>{{ $r['note'] }}</small>@endif</td></tr>
@endforeach
</tbody>
</table>@endif
</div>
@if ($d['side'] === 'ranges')
<div class="tech__side">@include('site.partials.material-bars', ['wide' => false, 'title' => $d['side_title']])</div>
@elseif ($d['side'] === 'highlights' && ($highlights || $ticks || $buttons))
<div class="tech__side"><div class="tech__hl reveal">
@if ($d['side_title'])<p class="eyebrow">{{ $d['side_title'] }}</p>@endif
@if ($highlights)<ul class="tech__stats">@foreach ($highlights as $h)<li><b>{{ $h['value'] }}@if ($h['note'] ?? '') <small>{{ $h['note'] }}</small>@endif</b><span>{{ $h['label'] ?? '' }}</span></li>@endforeach</ul>@endif
@if ($ticks)<ul class="tech__ticks">@foreach ($ticks as $t)<li>{{ $t }}</li>@endforeach</ul>@endif
@if ($buttons)<div class="tech__btns">{!! $buttons !!}</div>@endif
</div></div>
@endif
</div>
@if ($d['drawing'])
<figure class="drawing drawing--wide reveal">
@if ($d['drawing_layout'] === 'split')
{{-- R-Pro çizimi tek dosyadır: üst yarısı solda, alt yarısı sağda gösterilir. --}}
<div class="drawing__cols">
<div class="drawing__crop" style="--ar:1200/890;--mt:-3.4%">{!! Ui::img($d['drawing'], $d['drawing_alt']) !!}</div>
<div class="drawing__right">
<div aria-hidden="true" class="drawing__crop" style="--ar:1200/765;--mt:-78.4%">{!! Ui::img($d['drawing'], '') !!}</div>
@else
<div class="drawing__right"><div>{!! Ui::img($d['drawing'], $d['drawing_alt']) !!}</div>
@endif
@if ($forms)<ul class="forms">@foreach ($forms as $f)<li><b>{{ $f['label'] ?? '' }}</b> {{ $f['text'] ?? '' }}</li>@endforeach</ul>@endif
</div>
@if ($d['drawing_layout'] === 'split')</div>@endif
</figure>
@endif
</div>
</section>
