@php use App\Support\Blocks\Ui; @endphp
@php
    $products = array_slice(Ui::items($d['products'], 'image'), 0, 3);
    $tabs = Ui::items($d['tabs'], 'label');
    $contact = array_filter((array) $d['buttons'], fn ($b) => ($b['action'] ?? 'link') !== 'link');
    $class = 'ph '.($d['size'] === 'tall' ? 'ph--t' : 'ph--sm').($d['image'] ? '' : ' ph--nobg').($tabs ? ' ph--gal' : '').($products ? ' ph--prod' : '');
    $buttons = Ui::buttons($d['buttons']);
@endphp
<section {!! Ui::section($d, $block, $class, false) !!}>
@if ($d['image'])<div aria-hidden="true" class="ph__bg">{!! Ui::img($d['image'], '', ['high' => true, 'sizes' => '100vw']) !!}</div>@endif
@if ($d['ghost'])<span aria-hidden="true" class="ph__ghost">{{ $d['ghost'] }}</span>@endif
<div class="container ph__body">
@include('site.partials.breadcrumb')
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
<h1 class="split" id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h1>
@if ($d['text'])<p class="lead">{!! Ui::text($d['text']) !!}</p>@endif
@if ($buttons)<div @if ($contact) class="qa" @else class="btn-row" style="margin-top:26px" @endif>{!! $buttons !!}</div>@endif
@if ($tabs)<div aria-label="{{ __('Galeri türü') }}" class="tabs" role="tablist">@foreach ($tabs as $t)<a @if (! empty($t['active'])) aria-current="page" @endif class="tab" href="{{ $t['url'] ?? '' }}">{!! Ui::icon($t['icon'] ?? '') !!} {{ $t['label'] }}</a>@endforeach</div>@endif
</div>
@if ($products)<div aria-hidden="true" class="ph__prods">@foreach ($products as $p){!! Ui::img($p['image'], '', ['eager' => true, 'sizes' => '(max-width: 1000px) 1px, 404px']) !!}@endforeach</div>@endif
@include('site.partials.header-stats')
</section>
