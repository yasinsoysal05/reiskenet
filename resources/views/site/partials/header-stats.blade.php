{{-- Sayfa başlığının altındaki rakamlar. --}}
@if ($stats = \App\Support\Blocks\Ui::items($d['stats'], 'value', 'label'))
<div class="ph__stats"><div class="container"><ul class="reveal" style="--n:{{ count($stats) }}">@foreach ($stats as $s)<li><b>{!! \App\Support\Blocks\Ui::counter($s['value'] ?? '') !!}@if (trim($s['suffix'] ?? '') !== '')<sup>{{ $s['suffix'] }}</sup>@endif</b><span>{{ $s['label'] ?? '' }}</span></li>@endforeach</ul></div></div>
@endif
