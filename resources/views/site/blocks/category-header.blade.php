@php use App\Support\Blocks\Ui; @endphp
@php $specs = Ui::items($d['specs'], 'label', 'value'); $n = count($specs); @endphp
<section {!! Ui::section($d, $block, 'page-head '.($d['background_image'] ? 'page-head--cine' : 'page-head--simple'.($d['image'] ? ' has-media' : '')), false) !!}>
@if ($d['background_image'])<div aria-hidden="true" class="ph__bg">{!! Ui::img($d['background_image'], '', ['high' => true, 'sizes' => '100vw']) !!}</div>@endif
@if ($d['ghost'])<span aria-hidden="true" class="ph__ghost">{{ $d['ghost'] }}</span>@endif
<div class="container">
@include('site.partials.breadcrumb')
<div class="page-head__grid">
<div class="page-head__body">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
<h1 class="split" id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h1>
@if ($d['text'])<p class="lead">{!! Ui::text($d['text']) !!}</p>@endif
@if ($specs)<dl class="page-specs{{ $n === 2 || $n === 3 ? ' page-specs--'.$n : '' }}">@foreach ($specs as $s)<div><dt>{{ $s['label'] ?? '' }}</dt><dd>{{ $s['value'] ?? '' }}@if ($s['unit'] ?? '')<small>{{ $s['unit'] }}</small>@endif</dd></div>@endforeach</dl>@endif
</div>
@if ($d['image'])<div class="page-head__media sig">{!! Ui::img($d['image'], $d['image_alt'], ['high' => true, 'class' => $d['natural'] ? 'nat' : '']) !!}@if ($d['dimension'])<div aria-hidden="true" class="dim"><span>{{ $d['dimension'] }}</span></div>@endif</div>@endif
</div>
</div>
</section>
