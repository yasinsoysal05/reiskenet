@php use App\Support\Blocks\Ui; @endphp
@php $buttons = Ui::buttons($d['buttons']); @endphp
<section {!! Ui::section($d, $block) !!}><div class="container"><div class="story">
@if ($d['image'])<figure class="story__fig clip reveal">{!! Ui::img($d['image'], $d['image_alt']) !!}@if ($d['tag_value'] || $d['tag_label'])<figcaption class="story__tag"><b>{{ $d['tag_value'] }}</b><span>{{ $d['tag_label'] }}</span></figcaption>@endif</figure>@endif
<div class="story__txt">
@if ($d['eyebrow'])<p class="eyebrow reveal">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<p class="story__big reveal" id="{{ Ui::headingId($d, $block) }}">{!! Ui::text($d['title']) !!}</p>@endif
{!! preg_replace('/<p>/', '<p class="reveal">', (string) $d['content']) !!}
@if ($buttons)<div class="btn-row reveal">{!! $buttons !!}</div>@endif
</div>
</div></div></section>
