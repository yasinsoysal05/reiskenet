@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}><div class="container"><div class="prose prose--narrow">
{!! $d['content'] !!}
@if ($d['note'])<p class="legal-note">{!! Ui::text($d['note']) !!}</p>@endif
</div></div></section>
