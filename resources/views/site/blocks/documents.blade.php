@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}><div class="container">
@include('site.partials.section-head')
<ul class="dcs">
@foreach (Ui::items($d['items'], 'title') as $i => $f)
@php $file = \App\Support\Site::media($f['file'] ?? ''); @endphp
<li class="dc reveal"{!! Ui::delay($i, .07, 4) !!}>@if ($f['image'] ?? '')<a aria-hidden="true" class="dc__cover" {!! Ui::href($file) !!} tabindex="-1">{!! Ui::img($f['image'], $f['image_alt'] ?? '', ['sizes' => '(min-width: 700px) 322px, 100vw']) !!}</a>@endif
@if ($f['tag'] ?? '')<span class="dc__tag">{{ $f['tag'] }}</span>@endif<h3>{{ $f['title'] }}</h3>@if ($f['text'] ?? '')<p>{!! Ui::text($f['text']) !!}</p>@endif
@if ($file && $d['button_label'])<a class="btn btn--sm" {!! Ui::href($file) !!}>{!! Ui::icon('download') !!} {{ $d['button_label'] }}</a>@endif</li>
@endforeach
</ul>
</div></section>
