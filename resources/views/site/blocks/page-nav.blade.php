@php use App\Support\Blocks\Ui; @endphp
@if ($items = Ui::items($d['items'], 'label'))
<div class="subnav" id="subnav"><div class="container"><nav aria-label="{{ __('Sayfa içi gezinme') }}"><ul>@foreach ($items as $l)<li><a href="{{ $l['url'] ?? '' }}">{{ $l['label'] }}</a></li>@endforeach</ul></nav></div></div>
@endif
