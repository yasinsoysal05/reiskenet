{{-- Malzeme kalınlık çubukları. $wide: tam genişlik (birim küçük yazılır), $title: çubukların başlığı. --}}
@php
    use App\Support\Blocks\Ui;

    $rows = Ui::items($d['ranges'], 'label');
    [$min, $max] = [Ui::number($d['axis_min']), Ui::number($d['axis_max'])];
    $span = max(0.0001, $max - $min);
    $comma = ! str_contains((string) $d['axis_min'], '.');
    $percent = fn (float $v) => round(max(0, min(100, $v / $span * 100)), 2).'%';
    $ticks = [];
    for ($i = 0; $i <= min(12, (int) round($span / 0.1)); $i++) {
        $ticks[] = number_format($min + $i * 0.1, 2, $comma ? ',' : '.', '');
    }
    $label = __('İşlenebilen sac kalınlıkları').': '.implode('; ', array_map(fn ($r) => $r['label'].' '.($r['min'] ?? '').'–'.($r['max'] ?? '').' '.$d['unit'], $rows));
@endphp
@if ($rows)
<div aria-label="{{ $label }}" class="bars {{ $wide ? 'bars--wide ' : '' }}reveal" role="img">
@if ($title)<h3>{{ $title }}</h3>@endif
@foreach ($rows as $r)
<div class="bar"><span class="bar__name">{{ $r['label'] }}</span><span class="bar__val">{{ $r['min'] ?? '' }}–{{ $r['max'] ?? '' }} @if ($wide)<small>{{ $d['unit'] }}</small>@else{{ $d['unit'] }}@endif</span><div class="bar__track"><div class="bar__fill" style="--l:{{ $percent(Ui::number($r['min'] ?? 0) - $min) }};--w:{{ $percent(Ui::number($r['max'] ?? 0) - Ui::number($r['min'] ?? 0)) }}"></div></div></div>
@endforeach
<div aria-hidden="true" class="bars__axis">@foreach ($ticks as $t)<span>{{ $t }}</span>@endforeach</div>
</div>
@endif
