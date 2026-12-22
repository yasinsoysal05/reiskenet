@php use App\Support\Blocks\Ui; @endphp
@if ($items = Ui::lines($d['items']))
<div aria-hidden="true" class="mq"><div class="mq__track" id="mq">@foreach ($items as $t)<span>{{ $t }}</span>@endforeach</div></div>
@endif
