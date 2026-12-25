@php use App\Support\Blocks\Ui; @endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
<div class="grid-3">
@foreach (Ui::items($d['items'], 'title') as $i => $c)
@php
    $image = $c['image'] ?? '';
    $delay = $i % 3 ? '--d:.'.($i % 3).'s' : '';
    $style = implode(';', array_filter([$delay, $image ? '' : 'background:var(--tint)']));
@endphp
<a class="card reveal" {!! Ui::href($c['url'] ?? '') !!} @if ($style) style="{{ $style }}" @endif>
@if ($image)<div class="media media--pad" style="aspect-ratio:4/3">{!! Ui::img($image, $c['image_alt'] ?? '', ['class' => 'nat', 'sizes' => '(min-width: 1000px) 400px, (min-width: 700px) 50vw, 100vw']) !!}</div>@endif
<div class="card__body" @if (! $image) style="align-content:center;gap:18px" @endif>
@if (! $image && Ui::icon($c['icon'] ?? ''))<svg aria-hidden="true" class="icon" style="width:36px;height:36px;stroke-width:1.3;color:var(--acc-t)"><use href="#i-{{ $c['icon'] }}"></use></svg>@endif
@if ($c['count'] ?? '')<span class="row__count">{{ $c['count'] }}</span>@endif
<h3>{{ $c['title'] }}</h3>
@if ($c['text'] ?? '')<p>{!! Ui::text($c['text']) !!}</p>@endif
@if ($c['link_label'] ?? '')<span class="link">{{ $c['link_label'] }}{!! Ui::icon('arrow') !!}</span>@endif
</div>
</a>
@endforeach
</div>
</div>
</section>
