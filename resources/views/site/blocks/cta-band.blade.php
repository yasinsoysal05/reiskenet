@php use App\Support\Blocks\Ui; @endphp
@php $hid = Ui::headingId($d, $block); $buttons = Ui::buttons($d['buttons']); $product = $d['style'] === 'product'; @endphp
<section {!! Ui::section($d, $block, $d['style'] === 'closing' ? 'cta2' : 'series__cta', false) !!}>
<div class="container">
@if ($product)<div class="reveal">@endif
@if ($d['title'])<h2 @if (! $product) class="split" @endif id="{{ $hid }}">{{ $d['title'] }}</h2>@endif
@if ($d['text'])<p>{!! Ui::text($d['text']) !!}</p>@endif
@if ($product)</div>@endif
@if ($buttons)<div @if ($product) class="btn-row reveal" style="--d:.1s" @else class="btn-row" @endif>{!! $buttons !!}</div>@endif
</div>
</section>
